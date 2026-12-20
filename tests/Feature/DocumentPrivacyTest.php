<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Discos falsos en memoria: el test no toca archivos reales.
        Storage::fake('local');
        Storage::fake('public');
    }

    private function upload(User $user, string $type = Document::IDENTIFICACION)
    {
        return $this->actingAs($user)->post(route('profile.document'), [
            'document' => UploadedFile::fake()->image('ine.jpg'),
            'type' => $type,
        ]);
    }

    public function test_uploads_go_to_the_private_disk(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['role' => 'vigilador']);

        $this->upload($user)->assertRedirect('/profile');

        $document = Document::firstOrFail();
        Storage::disk('local')->assertExists('documents/'.$document->file_path);
        Storage::disk('public')->assertMissing('documents/'.$document->file_path);

        // El aviso al admin guarda el id en "data", no hay que leerlo del texto.
        $aviso = Notification::where('user_id', $admin->id)->firstOrFail();
        $this->assertSame($document->id, $aviso->data['document_id']);
    }

    public function test_unknown_document_types_are_rejected(): void
    {
        $this->upload(User::factory()->create(), 'Cualquier cosa')->assertSessionHasErrors('type');
        $this->assertSame(0, Document::count());
    }

    public function test_only_vigiladores_upload_criminal_records(): void
    {
        $this->upload(User::factory()->create(), 'Antecedentes penales')->assertSessionHasErrors('type');
    }

    public function test_owner_and_admin_can_see_a_document_but_others_cannot(): void
    {
        $owner = User::factory()->create(['role' => 'vigilador']);
        $this->upload($owner);
        $document = Document::firstOrFail();

        $this->actingAs($owner)->get(route('documents.show', $document))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('documents.show', $document))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('documents.show', $document))->assertForbidden();
    }

    public function test_guests_cannot_see_documents(): void
    {
        $owner = User::factory()->create();
        $this->upload($owner);
        auth()->logout();

        $this->get(route('documents.show', Document::firstOrFail()))->assertRedirect('/login');
    }

    public function test_old_documents_still_open_from_the_public_disk(): void
    {
        $owner = User::factory()->create();
        Storage::disk('public')->put('documents/viejo.jpg', 'contenido');
        $document = Document::create(['user_id' => $owner->id, 'file_path' => 'viejo.jpg', 'type' => Document::IDENTIFICACION, 'verified' => false]);

        $this->actingAs($owner)->get(route('documents.show', $document))->assertOk();
    }

    public function test_move_command_moves_old_files_to_the_private_disk(): void
    {
        $owner = User::factory()->create();
        Storage::disk('public')->put('documents/viejo.jpg', 'contenido');
        Document::create(['user_id' => $owner->id, 'file_path' => 'viejo.jpg', 'type' => Document::IDENTIFICACION, 'verified' => false]);

        $this->artisan('documents:move-to-private')->assertSuccessful();

        Storage::disk('local')->assertExists('documents/viejo.jpg');
        Storage::disk('public')->assertMissing('documents/viejo.jpg');
    }

    public function test_rejecting_a_document_deletes_the_file(): void
    {
        $owner = User::factory()->create();
        $this->upload($owner);
        $document = Document::firstOrFail();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.delete-document', $document))
            ->assertRedirect();

        Storage::disk('local')->assertMissing('documents/'.$document->file_path);
        $this->assertModelMissing($document);
    }
}
