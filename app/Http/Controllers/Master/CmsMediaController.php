<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\CmsMedia;
use App\Models\InvitationTemplate;
use App\Models\WeddingInvitation;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CmsMediaController extends Controller
{
    private function authorizeMaster(Request $request): void
    {
        abort_unless($request->user() && $request->user()->role === 'admin_master', 403);
    }

    /**
     * Convert PHP's upload error code into an actionable validation message.
     */
    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE => 'File ditolak oleh PHP karena melebihi upload_max_filesize ('.ini_get('upload_max_filesize').').',
            UPLOAD_ERR_FORM_SIZE => 'File melebihi batas ukuran yang dikirim oleh formulir.',
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Silakan coba kembali.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diterima server. Pilih file lalu coba kembali.',
            UPLOAD_ERR_NO_TMP_DIR => 'PHP tidak menemukan direktori sementara upload. Periksa konfigurasi upload_tmp_dir.',
            UPLOAD_ERR_CANT_WRITE => 'PHP tidak dapat menulis file ke direktori sementara. Periksa izin folder temporary.',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.',
            default => 'PHP gagal menerima file (kode upload: '.$error.'). Periksa konfigurasi PHP dan log server.',
        };
    }

    private function iniSizeToBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        return match ($unit) {
            'g' => (int) ($number * 1024 * 1024 * 1024),
            'm' => (int) ($number * 1024 * 1024),
            'k' => (int) ($number * 1024),
            default => (int) $number,
        };
    }

    /**
     * Verify MP3 content instead of trusting the filename alone.
     */
    private function isMp3File(UploadedFile $file): bool
    {
        $path = $file->getRealPath() ?: $file->getPathname();
        $handle = @fopen($path, 'rb');

        if (! $handle) {
            return false;
        }

        // Read enough data to find an MPEG frame even when the file has
        // ID3 metadata or a large metadata header.
        $data = fread($handle, 65536);
        fclose($handle);

        if (! is_string($data) || $data === '') {
            return false;
        }

        if (str_starts_with($data, 'ID3')) {
            return true;
        }

        $length = strlen($data);
        for ($i = 0; $i < $length - 1; $i++) {
            $first = ord($data[$i]);
            $second = ord($data[$i + 1]);

            // MPEG audio frame sync, valid layer and non-reserved bitrate.
            if (
                $first === 0xFF
                && ($second & 0xE0) === 0xE0
                && (($second >> 1) & 0x03) !== 0
                && (($second >> 4) & 0x0F) !== 0
                && (($second >> 4) & 0x0F) !== 0x0F
            ) {
                return true;
            }
        }

        return false;
    }

    public function index(Request $request)
    {
        $this->authorizeMaster($request);
        $media = CmsMedia::latest()->paginate(30);

        return view('master.cms.media', compact('media'));
    }

    public function store(Request $request)
    {
        $this->authorizeMaster($request);

        $request->validate([
            'purpose' => ['nullable', 'in:image,gallery,audio,video,file,cover_image,page_background_image,cover_video,page_background_video,cover_music'],
        ]);

        $file = $request->file('file');

        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
            $postMaxBytes = $this->iniSizeToBytes((string) ini_get('post_max_size'));

            if ($contentLength > 0 && $postMaxBytes > 0 && $contentLength > $postMaxBytes) {
                $message = 'Total request melebihi post_max_size PHP ('.ini_get('post_max_size').').';
            } else {
                $error = $file instanceof UploadedFile ? $file->getError() : UPLOAD_ERR_NO_FILE;
                $message = $this->uploadErrorMessage($error);
            }

            throw ValidationException::withMessages(['file' => $message]);
        }

        $request->validate([
            'file' => ['required', 'file', 'max:51200'],
        ]);

        $mime = $file->getMimeType();
        $purpose = $request->input('purpose');
        $extension = strtolower($file->getClientOriginalExtension());
        $originalExtension = strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));

        // Fileinfo can misclassify MP3 files as video on some PHP installations.
        // Only normalize the MIME when the uploaded content has an MP3 signature.
        if (
            in_array($purpose, ['audio', 'cover_music'], true)
            && in_array($extension ?: $originalExtension, ['mp3'], true)
            && $this->isMp3File($file)
        ) {
            $mime = 'audio/mpeg';
        }

        $allowed = [
            'image' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            'audio' => ['audio/mpeg', 'audio/mp3', 'audio/x-mpeg', 'audio/wav', 'audio/ogg', 'audio/mp4', 'audio/aac', 'audio/x-aac', 'audio/x-m4a'],
            'video' => ['video/mp4', 'video/webm', 'video/quicktime'],
            'document' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        ];

        $type = null;
        foreach ($allowed as $candidate => $mimes) {
            if (in_array($mime, $mimes, true)) {
                $type = $candidate;
                break;
            }
        }

        // Some audio-only MP4/M4A files are reported by PHP fileinfo as video/mp4.
        // When the CMS explicitly requests audio, treat this container as audio media.
        if (
            in_array($purpose, ['audio', 'cover_music'], true)
            && $mime === 'video/mp4'
            && in_array($extension, ['mp4', 'm4a'], true)
        ) {
            $type = 'audio';
        }

        if (! $type) {
            throw ValidationException::withMessages([
                'file' => 'Format file tidak diizinkan. MIME yang terdeteksi: '.($mime ?: 'tidak diketahui').'.',
            ]);
        }
        $expectedType = in_array($purpose, ['gallery', 'cover_image', 'page_background_image'], true) ? 'image'
            : (in_array($purpose, ['cover_video', 'page_background_video'], true) ? 'video'
                : ($purpose === 'cover_music' ? 'audio' : ($purpose === 'file' ? 'document' : $purpose)));

        if ($expectedType && $expectedType !== $type) {
            throw ValidationException::withMessages([
                'file' => 'Jenis file tidak sesuai dengan blok yang sedang diedit. Diharapkan '.$expectedType.', terdeteksi '.$type.'.',
            ]);
        }

        $path = $file->store('cms/media/'.$type, 'public');

        if (! $path) {
            throw ValidationException::withMessages([
                'file' => 'File diterima PHP, tetapi gagal disimpan ke storage/app/public. Periksa izin folder storage dan konfigurasi disk public.',
            ]);
        }

        $media = CmsMedia::create([
            'uploaded_by' => $request->user()->id,
            'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $mime,
            'file_type' => $type,
            'file_size' => $file->getSize(),
            'metadata' => ['extension' => strtolower($file->getClientOriginalExtension())],
        ]);

        if (! $request->expectsJson()) {
            return redirect()->route('master.media.index')->with('success', 'Media berhasil diunggah.');
        }

        return response()->json([
            'id' => $media->id,
            'name' => $media->name,
            'url' => $media->url,
            'type' => $media->file_type,
            'mime_type' => $media->mime_type,
        ], 201);
    }

    public function destroy(Request $request, CmsMedia $media)
    {
        $this->authorizeMaster($request);
        // Keep files safe by refusing deletion while any saved template references the media.
        $referencesMedia = function ($blocks) use ($media, &$referencesMedia) {
            foreach ($blocks ?? [] as $block) {
                if ((int) data_get($block, 'content.media_id') === $media->id
                    || (int) data_get($block, 'content.background_image_media_id') === $media->id) {
                    return true;
                }

                if ($referencesMedia(is_array(data_get($block, 'children')) ? data_get($block, 'children') : [])) return true;

                foreach (data_get($block, 'content.items', []) as $item) {
                    if ((int) data_get($item, 'media_id') === $media->id) {
                        return true;
                    }
                }
            }

            return false;
        };

        $usedInTemplates = InvitationTemplate::query()->get(['id', 'schema'])->contains(
            fn ($template) => $referencesMedia(data_get($template->schema, 'blocks', []))
                || (int) data_get($template->schema, 'settings.cover.background_media_id') === $media->id
                || (int) data_get($template->schema, 'settings.cover.music_media_id') === $media->id
                || (int) data_get($template->schema, 'settings.page_background.media_id') === $media->id
        );
        $usedInInvitations = WeddingInvitation::query()->get(['id', 'blocks', 'template_snapshot'])->contains(
            fn ($invitation) => $referencesMedia($invitation->blocks ?? [])
                || (int) data_get($invitation->template_snapshot, 'schema.settings.cover.background_media_id') === $media->id
                || (int) data_get($invitation->template_snapshot, 'schema.settings.cover.music_media_id') === $media->id
                || (int) data_get($invitation->template_snapshot, 'schema.settings.page_background.media_id') === $media->id
        );
        abort_if($usedInTemplates || $usedInInvitations, 422, 'File masih digunakan oleh template, sampul, musik, atau background undangan.');
        Storage::disk('public')->delete($media->file_path);
        $media->delete();

        return back()->with('success', 'Media berhasil dihapus.');
    }
}
