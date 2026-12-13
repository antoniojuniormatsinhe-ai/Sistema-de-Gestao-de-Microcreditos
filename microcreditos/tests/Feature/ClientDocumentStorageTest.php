<?php

use App\Models\Client;
use App\Models\User;
use App\Services\DocumentImageOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function documentClient(User $user, string $suffix = ''): Client
{
    return Client::create([
        'name' => 'Cliente Documento '.$suffix,
        'bi_number' => 'BI-DOC-'.$user->id.$suffix,
        'cell_number' => '847'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT).$suffix,
        'residence' => 'Maputo',
        'user_id' => $user->id,
    ]);
}

function fakePdf(string $name = 'document.pdf', int $size = 128): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n".str_repeat(' ', max(0, $size - 9)));
}

it('stores PDFs privately, serves them only to the client owner, and cleans replaced and deleted documents', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $client = documentClient($user);

    $this->actingAs($user)
        ->post(route('clientes.store'), [
            'name' => $client->name,
            'bi_number' => 'BI-DOC-UPLOAD',
            'cell_number' => '847123456',
            'residence' => 'Maputo',
            'bi_document' => fakePdf(),
        ])
        ->assertRedirect(route('dashboard.index'));

    $uploadedClient = Client::query()->where('bi_number', 'BI-DOC-UPLOAD')->firstOrFail();
    expect($uploadedClient->bi_document)->toStartWith('clients/documents/');
    Storage::disk('local')->assertExists($uploadedClient->bi_document);

    $this->get(route('clientes.documento', $uploadedClient->id))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $otherUser = User::factory()->create();
    $this->actingAs($otherUser)
        ->get(route('clientes.documento', $uploadedClient->id))
        ->assertNotFound();

    $oldPath = $uploadedClient->bi_document;
    $this->actingAs($user)
        ->put(route('clientes.update', $uploadedClient->id), [
            'name' => $uploadedClient->name,
            'bi_number' => $uploadedClient->bi_number,
            'cell_number' => $uploadedClient->cell_number,
            'residence' => $uploadedClient->residence,
            'bi_document' => fakePdf('replacement.pdf'),
        ])
        ->assertRedirect(route('dashboard.index'));

    Storage::disk('local')->assertMissing($oldPath);
    $newPath = $uploadedClient->fresh()->bi_document;
    Storage::disk('local')->assertExists($newPath);

    $this->delete(route('clientes.destroy', $uploadedClient->id))
        ->assertRedirect(route('dashboard.index'));
    Storage::disk('local')->assertMissing($newPath);
});

it('compresses uploaded images and stores them as JPEG in private storage', function () {
    Storage::fake('local');
    $optimizer = Mockery::mock(DocumentImageOptimizer::class);
    $optimizer->shouldReceive('compress')->once()->andReturn('compressed-jpeg');
    $this->app->instance(DocumentImageOptimizer::class, $optimizer);

    $user = User::factory()->create();
    $this->actingAs($user)
        ->post(route('clientes.store'), [
            'name' => 'Cliente com imagem',
            'bi_number' => 'BI-DOC-IMAGE',
            'cell_number' => '847654321',
            'residence' => 'Maputo',
            'bi_document' => UploadedFile::fake()->createWithContent(
                'document.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/U6kAAAAASUVORK5CYII=')
            ),
        ])
        ->assertRedirect(route('dashboard.index'));

    $client = Client::query()->where('bi_number', 'BI-DOC-IMAGE')->firstOrFail();
    expect($client->bi_document)->toMatch('#^clients/documents/.+\.jpg$#');
    Storage::disk('local')->assertExists($client->bi_document);
    expect(Storage::disk('local')->get($client->bi_document))->toBe('compressed-jpeg');
});

it('resizes and recompresses document images when GD is available', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $image = UploadedFile::fake()->image('large-document.jpg', 2400, 1800)->size(1200);
    $originalSize = $image->getSize();

    $this->actingAs($user)
        ->post(route('clientes.store'), [
            'name' => 'Cliente com imagem redimensionada',
            'bi_number' => 'BI-DOC-RESIZED',
            'cell_number' => '847111222',
            'residence' => 'Maputo',
            'bi_document' => $image,
        ])
        ->assertRedirect(route('dashboard.index'));

    $client = Client::query()->where('bi_number', 'BI-DOC-RESIZED')->firstOrFail();
    $storedImagePath = Storage::disk('local')->path($client->bi_document);
    [$width, $height] = getimagesize($storedImagePath);

    expect(max($width, $height))->toBeLessThanOrEqual(1600)
        ->and(filesize($storedImagePath))->toBeLessThan($originalSize);
})->skip(! extension_loaded('gd'), 'The GD extension is required for server-side image processing.');

it('rejects PDFs larger than 3 MB', function () {
    Storage::fake('local');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('clientes.create'))
        ->post(route('clientes.store'), [
            'name' => 'Cliente PDF grande',
            'bi_number' => 'BI-DOC-LARGE',
            'cell_number' => '847333333',
            'residence' => 'Maputo',
            'bi_document' => fakePdf('large.pdf', (3 * 1024 * 1024) + 1),
        ])
        ->assertSessionHasErrors('bi_document');

    Storage::disk('local')->assertDirectoryEmpty('clients/documents');
});

it('does not treat already-private documents as legacy documents to migrate again', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $client = documentClient($user, '-PRIVATE');
    $client->update(['bi_document' => 'clients/documents/already-private.pdf']);

    $this->artisan('clients:migrate-documents')->assertExitCode(0);
});
