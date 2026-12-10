<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\CmsMedia;
use App\Models\InvitationTemplate;
use App\Models\WeddingInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CmsMediaController extends Controller
{
    private function authorizeMaster(Request $request): void
    {
        abort_unless($request->user() && $request->user()->role === 'admin_master', 403);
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
        $request->validate(['file' => ['required', 'file', 'max:51200'], 'purpose' => ['nullable', 'in:image,gallery,audio,video,file,cover_image,page_background_image,cover_video,page_background_video,cover_music']]);
        $file = $request->file('file');
        $mime = $file->getMimeType();
        $allowed = [
            'image' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            'audio' => ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/mp4', 'audio/aac', 'audio/x-aac', 'audio/x-m4a'],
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
        if (! $type) {
            throw ValidationException::withMessages(['file' => 'Format file tidak diizinkan. Gunakan gambar, audio, video, PDF, DOCX, XLSX, atau PPTX yang didukung.']);
        }
        $purpose = $request->input('purpose');
        $expectedType = in_array($purpose, ['gallery', 'cover_image', 'page_background_image'], true) ? 'image'
            : (in_array($purpose, ['cover_video', 'page_background_video'], true) ? 'video'
                : ($purpose === 'cover_music' ? 'audio' : ($purpose === 'file' ? 'document' : $purpose)));
        if ($expectedType && $expectedType !== $type) {
            throw ValidationException::withMessages(['file' => 'Jenis file tidak sesuai dengan blok yang sedang diedit.']);
        }

        $path = $file->store('cms/media/'.$type, 'public');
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
            'id' => $media->id, 'name' => $media->name,
            'url' => $media->url, 'type' => $media->file_type,
            'mime_type' => $media->mime_type,
        ], 201);
    }

    public function destroy(Request $request, CmsMedia $media)
    {
        $this->authorizeMaster($request);
        // Keep files safe by refusing deletion while any saved template references the media.
        $referencesMedia = function ($blocks) use ($media) {
            foreach ($blocks ?? [] as $block) {
                if ((int) data_get($block, 'content.media_id') === $media->id) {
                    return true;
                }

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
