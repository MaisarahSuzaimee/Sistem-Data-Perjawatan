<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;

function uploadTemporaryFile(string $name, string $content)
{
    // Real files on purpose: UploadedFile::fake() guesses the type from the name.
    $path = tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($path, $content);

    return test()->postJson(
        (new GenerateSignedUploadUrl)->forLocal(),
        ['files' => [new UploadedFile($path, $name, null, null, true)]],
    );
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('tmp-for-tests');
});

it('refuses uploads before login, even with a valid signed url', function () {
    uploadTemporaryFile('surat.pdf', "%PDF-1.4\n%%EOF")->assertUnauthorized();
});

it('refuses files that are not documents, images or csv', function (string $name, string $content) {
    test()->actingAs(User::make(['role' => 1]));

    uploadTemporaryFile($name, $content)->assertUnprocessable();
})->with([
    'php file' => ['probe.php', '<?php echo 1;'],
    'php content named as image' => ['probe.png', '<?php echo 1;'],
    'image header with php name' => ['probe.php', "GIF89a\x01\x00\x01\x00\x00\x00\x00;<?php echo 1;"],
    'html page' => ['page.html', '<!DOCTYPE html><html><body>x</body></html>'],
    'svg image' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'],
]);

it('still accepts the files the forms use', function (string $name, string $content) {
    test()->actingAs(User::make(['role' => 1]));

    uploadTemporaryFile($name, $content)->assertOk()->assertJsonStructure(['paths']);
})->with([
    'pdf attachment' => ['pekeliling.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"],
    'profile picture' => ['avatar.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')],
    'user import' => ['pengguna.csv', "name,nokp,email\nAli,900101015555,ali@example.com\n"],
    'user import from excel' => ['pengguna.csv', "\xEF\xBB\xBFname;nokp;email\r\nAli;900101015555;ali@example.com\r\n"],
]);

it('tells search engines not to index any page', function (string $path) {
    expect(test()->get($path)->headers->get('X-Robots-Tag'))->toContain('noindex');
})->with(['/', '/app/login', '/app/waran-jawatans?search=spam', '/page-that-does-not-exist']);

it('keeps the deploy token out of the repository', function () {
    $script = file_get_contents(public_path('deploy.php'));

    expect($script)->not->toMatch('/[\'"][A-Za-z0-9]{32,}[\'"]/')
        ->and($script)->not->toContain("\$_GET['token']");
});
