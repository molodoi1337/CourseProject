<?php

namespace Tests\Feature;

use App\Exports\TemplateExport;
use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/**
 * Импорт слов из файлов и экспорт данных.
 */
class ImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    private User $user;

    private Deck $deck;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->deck = Deck::factory()->for($this->user, 'owner')->create();
        Card::factory()->for($this->deck)->create(['word' => 'cat']);
    }

    private function csv(string $content, string $name = 'words.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_csv_import_adds_words_skips_duplicates_and_reports_errors(): void
    {
        $file = $this->csv(
            "слово;перевод;транскрипция;часть речи\n".
            "dog;собака;[dɒɡ];существительное\n".
            "Cat;кошка;;\n".          // уже есть в наборе — пропускается
            "run;;;глагол\n".          // нет перевода — ошибка
            "house;дом;haʊs;noun\n"
        );

        $this->actingAs($this->user)->post(route('decks.import', $this->deck), ['file' => $file])
            ->assertRedirect(route('decks.import', $this->deck))
            ->assertSessionHas('importErrors', fn ($errors) => array_keys($errors) === [4]);

        $this->assertSame(3, $this->deck->cards()->count());
        $dog = $this->deck->cards()->firstWhere('word', 'dog');
        $this->assertSame('dɒɡ', $dog->transcription);
        $this->assertSame('noun', $dog->part_of_speech->value);
    }

    public function test_csv_in_windows_1251_with_comma_delimiter_is_imported(): void
    {
        $content = mb_convert_encoding("word,translation\ntable,стол\nchair,стул\n", 'Windows-1251', 'UTF-8');

        $this->actingAs($this->user)->post(route('decks.import', $this->deck), ['file' => $this->csv($content)]);

        $this->assertSame('стол', $this->deck->cards()->firstWhere('word', 'table')?->translation);
        $this->assertSame(3, $this->deck->cards()->count());
    }

    public function test_xlsx_import(): void
    {
        // Файл XLSX формируется тем же шаблоном, который скачивает пользователь
        $file = UploadedFile::fake()->createWithContent('words.xlsx', Excel::raw(new TemplateExport, ExcelFormat::XLSX));

        $this->actingAs($this->user)->post(route('decks.import', $this->deck), ['file' => $file]);

        $this->assertSame(2, $this->deck->cards()->count()); // cat уже был в наборе (из шаблона пропущен) + run
        $this->assertNotNull($this->deck->cards()->firstWhere('word', 'run'));
    }

    public function test_file_without_required_columns_is_rejected(): void
    {
        $this->actingAs($this->user)->post(route('decks.import', $this->deck), ['file' => $this->csv("a;b\n1;2\n")])
            ->assertSessionHas('error');

        $this->assertSame(1, $this->deck->cards()->count());
    }

    public function test_import_rejects_wrong_file_type(): void
    {
        $file = UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload');

        $this->actingAs($this->user)->post(route('decks.import', $this->deck), ['file' => $file])
            ->assertSessionHasErrors('file');
    }

    public function test_only_owner_can_import(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('decks.import', $this->deck), ['file' => $this->csv("слово;перевод\nx;y\n")])
            ->assertForbidden();
    }

    public function test_deck_export_in_all_formats(): void
    {
        $this->actingAs($this->user)->get(route('decks.export', [$this->deck, 'json']))
            ->assertOk()
            ->assertDownload();

        $json = json_decode($this->actingAs($this->user)->get(route('decks.export', [$this->deck, 'json']))->streamedContent(), true);
        $this->assertSame($this->deck->title, $json['title']);
        $this->assertSame('cat', $json['cards'][0]['word']);

        $this->actingAs($this->user)->get(route('decks.export', [$this->deck, 'csv']))->assertOk()->assertDownload();
        $this->actingAs($this->user)->get(route('decks.export', [$this->deck, 'xlsx']))->assertOk()->assertDownload();
        $this->actingAs($this->user)->get('/decks/'.$this->deck->id.'/export.exe')->assertNotFound();
    }

    public function test_progress_report_in_pdf_and_xlsx(): void
    {
        $period = ['from' => today()->subDays(7)->format('Y-m-d'), 'to' => today()->format('Y-m-d')];

        $this->actingAs($this->user)->get(route('stats.report', ['pdf'] + $period))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->user)->get(route('stats.report', ['xlsx'] + $period))->assertOk()->assertDownload();

        // Период, где начало позже конца, отклоняется
        $this->actingAs($this->user)->get(route('stats.report', ['pdf', 'from' => '2026-10-10', 'to' => '2026-10-01']))
            ->assertSessionHasErrors('from');
    }
}
