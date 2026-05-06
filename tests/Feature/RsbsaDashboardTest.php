<?php

namespace Tests\Feature;

use App\Models\Beneficiary;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RsbsaDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_analytics_respects_filters(): void
    {
        Beneficiary::create([
            'rsbsa_no' => '001',
            'first_name' => 'Ana',
            'last_name' => 'Farmer',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Female',
            'is_farmer' => true,
        ]);

        Beneficiary::create([
            'rsbsa_no' => '002',
            'first_name' => 'Ben',
            'last_name' => 'Fisher',
            'province' => 'Bukidnon',
            'municipality' => 'Valencia City',
            'barangay' => 'Lurugan',
            'gender' => 'Male',
            'is_fisherfolk' => true,
            'is_4ps' => true,
        ]);

        $response = $this->getJson(route('rsbsa.analytics', [
            'province' => 'Bukidnon',
            'gender' => 'Female',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('stats.total', 1)
            ->assertJsonPath('stats.farmers', 1)
            ->assertJsonPath('stats.fisherfolk', 0)
            ->assertJsonPath('charts.province.labels.0', 'Bukidnon');
    }

    public function test_dashboard_analytics_returns_barangay_chart_when_municipality_is_filtered(): void
    {
        Beneficiary::create([
            'rsbsa_no' => '010',
            'first_name' => 'Lina',
            'last_name' => 'North',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Female',
            'is_farmer' => true,
        ]);

        Beneficiary::create([
            'rsbsa_no' => '011',
            'first_name' => 'Mario',
            'last_name' => 'South',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Can-ayan',
            'gender' => 'Male',
            'is_farmer' => true,
        ]);

        Beneficiary::create([
            'rsbsa_no' => '012',
            'first_name' => 'Tina',
            'last_name' => 'Elsewhere',
            'province' => 'Bukidnon',
            'municipality' => 'Valencia City',
            'barangay' => 'Lurugan',
            'gender' => 'Female',
            'is_fisherfolk' => true,
        ]);

        $response = $this->getJson(route('rsbsa.analytics', [
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('charts.barangay.labels.0', 'Aglayan')
            ->assertJsonPath('charts.barangay.labels.1', 'Can-ayan')
            ->assertJsonPath('charts.barangay.data.0', 1)
            ->assertJsonPath('charts.barangay.data.1', 1);
    }

    public function test_dashboard_analytics_returns_sex_by_age_bracket_chart(): void
    {
        Beneficiary::create([
            'rsbsa_no' => '013',
            'first_name' => 'Mila',
            'last_name' => 'Teen',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Female',
            'birthday' => now()->subYears(17)->toDateString(),
        ]);

        Beneficiary::create([
            'rsbsa_no' => '014',
            'first_name' => 'Marco',
            'last_name' => 'Adult',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Male',
            'birthday' => now()->subYears(24)->toDateString(),
        ]);

        Beneficiary::create([
            'rsbsa_no' => '015',
            'first_name' => 'Lorna',
            'last_name' => 'Senior',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Can-ayan',
            'gender' => 'Female',
            'birthday' => now()->subYears(62)->toDateString(),
        ]);

        $response = $this->getJson(route('rsbsa.analytics'));

        $response
            ->assertOk()
            ->assertJsonPath('charts.sex_by_age.labels.0', '18 Below')
            ->assertJsonPath('charts.sex_by_age.labels.1', '18-25')
            ->assertJsonPath('charts.sex_by_age.labels.5', '60-90')
            ->assertJsonPath('charts.sex_by_age.datasets.0.label', 'Male')
            ->assertJsonPath('charts.sex_by_age.datasets.1.label', 'Female')
            ->assertJsonPath('charts.sex_by_age.datasets.0.data.1', 1)
            ->assertJsonPath('charts.sex_by_age.datasets.1.data.0', 1)
            ->assertJsonPath('charts.sex_by_age.datasets.1.data.5', 1);
    }

    public function test_records_and_export_use_same_filters(): void
    {
        Beneficiary::create([
            'rsbsa_no' => '003',
            'first_name' => 'Carlo',
            'last_name' => 'Worker',
            'province' => 'Camiguin',
            'municipality' => 'Mambajao',
            'barangay' => 'Poblacion',
            'gender' => 'Male',
            'is_farmworker' => true,
            'is_pwd' => true,
        ]);

        Beneficiary::create([
            'rsbsa_no' => '004',
            'first_name' => 'Dina',
            'last_name' => 'Youth',
            'province' => 'Camiguin',
            'municipality' => 'Catarman',
            'barangay' => 'Bonbon',
            'gender' => 'Female',
            'is_agriyouth' => true,
        ]);

        $recordsResponse = $this->getJson(route('rsbsa.records', [
            'province' => 'Camiguin',
            'category' => 'PWD',
        ]));

        $recordsResponse
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.rsbsa_no', '003')
            ->assertJsonPath('data.0.first_name', 'Carlo')
            ->assertJsonPath('data.0.last_name', 'Worker')
            ->assertJsonPath('data.0.barangay', 'Poblacion')
            ->assertJsonPath('data.0.municipality', 'Mambajao')
            ->assertJsonPath('data.0.province', 'Camiguin')
            ->assertJsonPath('data.0.farmworker', true)
            ->assertJsonPath('data.0.pwd', true);

        $exportResponse = $this->get(route('rsbsa.export.csv', [
            'province' => 'Camiguin',
            'category' => 'PWD',
        ]));

        $exportResponse
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $exportResponse->streamedContent();

        $this->assertStringContainsString('003', $content);
        $this->assertStringNotContainsString('004', $content);
    }

    public function test_records_are_sorted_alphabetically_by_name_by_default(): void
    {
        Beneficiary::create([
            'rsbsa_no' => '021',
            'first_name' => 'Zelda',
            'last_name' => 'Rivera',
            'province' => 'Camiguin',
            'municipality' => 'Mambajao',
            'barangay' => 'Poblacion',
            'gender' => 'Female',
        ]);

        Beneficiary::create([
            'rsbsa_no' => '022',
            'first_name' => 'Aaron',
            'last_name' => 'Santos',
            'province' => 'Camiguin',
            'municipality' => 'Mambajao',
            'barangay' => 'Poblacion',
            'gender' => 'Male',
        ]);

        $response = $this->getJson(route('rsbsa.records'));

        $response
            ->assertOk()
            ->assertJsonPath('data.0.first_name', 'Aaron')
            ->assertJsonPath('data.1.first_name', 'Zelda');
    }

    public function test_records_can_be_searched_by_rsbsa_number(): void
    {
        Beneficiary::create([
            'rsbsa_no' => '10-042-01-001-000123',
            'first_name' => 'Maria',
            'last_name' => 'Lopez',
            'province' => 'Camiguin',
            'municipality' => 'Mambajao',
            'barangay' => 'Poblacion',
            'gender' => 'Female',
        ]);

        Beneficiary::create([
            'rsbsa_no' => '10-042-01-001-000999',
            'first_name' => 'Jose',
            'last_name' => 'Santos',
            'province' => 'Camiguin',
            'municipality' => 'Mambajao',
            'barangay' => 'Poblacion',
            'gender' => 'Male',
        ]);

        $response = $this->getJson(route('rsbsa.records', [
            'registry_rsbsa_no' => '000123',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.rsbsa_no', '10-042-01-001-000123');
    }

    public function test_csv_import_replaces_old_registry_and_preserves_utf8_names(): void
    {
        Storage::fake('local');

        Beneficiary::create([
            'rsbsa_no' => 'old-001',
            'first_name' => 'Old',
            'last_name' => 'Record',
            'province' => 'Old Province',
            'municipality' => 'Old Municipality',
            'barangay' => 'Old Barangay',
            'gender' => 'Male',
        ]);

        $csv = <<<CSV
rsbsa_no,first_name,last_name,ext_name,farmer_address_bgy,farmer_address_mun,farmer_address_prv,birthday,gender,farmer,farmworker,fisherfolk,IP,PWD,4Ps,AGRIYOUTH,FARMER,FARMWORKER,FISHERFOLK
1001,JUAN,PEÑA,,SEÑOR,SINACABAN,MISAMIS OCCIDENTAL,9/20/1969,MALE,YES,NO,NO,NO,2,2,NO,YES,NO,NO
CSV;

        $file = UploadedFile::fake()->createWithContent('registry.csv', $csv);

        $response = $this->post(route('rsbsa.upload.store'), [
            'file' => $file,
            'import_data' => '1',
        ], [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('history.imported_records', 1);

        $this->assertDatabaseCount('beneficiaries', 1);
        $this->assertDatabaseHas('beneficiaries', [
            'rsbsa_no' => '1001',
            'first_name' => 'JUAN',
            'last_name' => 'PEÑA',
            'barangay' => 'SEÑOR',
            'municipality' => 'SINACABAN',
            'province' => 'MISAMIS OCCIDENTAL',
        ]);
    }

    public function test_merge_import_updates_existing_beneficiary_flags_and_commodity_data(): void
    {
        Storage::fake('local');

        Beneficiary::create([
            'rsbsa_no' => '1001',
            'first_name' => 'JASON',
            'last_name' => 'QUIRITAN',
            'province' => 'BUKIDNON',
            'municipality' => 'MALAYBALAY CITY',
            'barangay' => 'A',
            'gender' => 'Male',
            'is_farmer' => false,
            'is_pwd' => false,
            'commodity_metrics' => ['banana' => 2],
            'livestock_metrics' => ['swine' => 3],
        ]);

        $csv = <<<CSV
rsbsa_no,first_name,last_name,ext_name,farmer_address_bgy,farmer_address_mun,farmer_address_prv,birthday,gender,farmer,farmworker,fisherfolk,IP,PWD,4Ps,AGRIYOUTH,banana,cacao,swine,cattle
1001,JASON,QUIRITAN,,A,MALAYBALAY CITY,BUKIDNON,9/20/1969,MALE,YES,NO,NO,NO,YES,NO,NO,12,5,8,4
CSV;

        $file = UploadedFile::fake()->createWithContent('registry-update.csv', $csv);

        $response = $this->post(route('rsbsa.upload.store'), [
            'file' => $file,
            'import_data' => '1',
            'import_mode' => 'merge',
            'report_profile' => 'full_registry',
        ], [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('history.imported_records', 1);

        $this->assertDatabaseCount('beneficiaries', 1);
        $this->assertDatabaseHas('beneficiaries', [
            'rsbsa_no' => '1001',
            'first_name' => 'JASON',
            'last_name' => 'QUIRITAN',
            'is_farmer' => true,
            'is_pwd' => true,
        ]);

        $beneficiary = Beneficiary::where('rsbsa_no', '1001')->firstOrFail();

        $this->assertSame(12.0, (float) ($beneficiary->commodity_metrics['banana'] ?? 0));
        $this->assertSame(5.0, (float) ($beneficiary->commodity_metrics['cacao'] ?? 0));
        $this->assertSame(8.0, (float) ($beneficiary->livestock_metrics['swine'] ?? 0));
        $this->assertSame(4.0, (float) ($beneficiary->livestock_metrics['cattle'] ?? 0));
    }

    public function test_merge_import_preserves_existing_birthday_as_database_date_when_csv_has_no_birthday(): void
    {
        Storage::fake('local');

        Beneficiary::create([
            'rsbsa_no' => '10-018-01-001-T5UNGZ',
            'first_name' => 'MARIETA',
            'last_name' => 'JABOL',
            'province' => 'CAMIGUIN',
            'municipality' => 'CATARMAN',
            'barangay' => 'ALGA',
            'birthday' => '1964-03-30',
            'gender' => 'Female',
            'is_farmer' => false,
        ]);

        $csv = <<<CSV
rsbsa_no,first_name,middle_name,last_name,ext_name,farmer_address_bgy,farmer_address_mun,farmer_address_prv,gender,crop_area,verified_area(for_testing),farmer,farmworker,fisherfolk,agency,IP,PWD,4Ps,AGRIYOUTH,lanzones
10-018-01-001-T5UNGZ,MARIETA,,JABOL,,ALGA,CATARMAN,CAMIGUIN,FEMALE,0.5,0.5,YES,NO,NO,DA,NO,NO,NO,NO,0.5
CSV;

        $file = UploadedFile::fake()->createWithContent('cam-update.csv', $csv);

        $response = $this->post(route('rsbsa.upload.store'), [
            'file' => $file,
            'import_data' => '1',
            'import_mode' => 'merge',
            'report_profile' => 'full_registry',
        ], [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('history.imported_records', 1);

        $rawBirthday = DB::table('beneficiaries')
            ->where('rsbsa_no', '10-018-01-001-T5UNGZ')
            ->value('birthday');

        $this->assertSame('1964-03-30', (string) $rawBirthday);
    }

    public function test_replace_import_supports_row_based_commodity_csv_files(): void
    {
        Storage::fake('local');

        Beneficiary::create([
            'rsbsa_no' => 'old-commodity',
            'first_name' => 'OLD',
            'last_name' => 'RECORD',
            'province' => 'Old Province',
            'municipality' => 'Old Municipality',
            'barangay' => 'Old Barangay',
            'gender' => 'Male',
        ]);

        $csv = <<<CSV
rsbsa_no,control_no,first_name,middle_name,last_name,ext_name,farmer_address_bgy,farmer_address_mun,farmer_address_prv,birthday,gender,contact_num,cropname,crop_area,verified_area(for_testing),farmer,farmworker,fisherfolk,agency,farm_type,date_created,kyc_updated,parcel_updated
09-72-09-005-000001,10-42-12-032-000126,ACE VINCENT,LISO,TEMPLO,,UNIDOS,PLARIDEL,MISAMIS OCCIDENTAL,1987-09-21,MALE,09078732007,Cacao,2.8800,3.0100,YES,NO,NO,DA,,2021-03-25T04:30:55.000Z,2024-01-16T08:54:47.000Z,2023-04-19T03:00:57.000Z
09-72-09-005-000001,10-42-12-032-000126,ACE VINCENT,LISO,TEMPLO,,UNIDOS,PLARIDEL,MISAMIS OCCIDENTAL,1987-09-21,MALE,09078732007,Coconut,5.8800,3.0100,YES,NO,NO,DA,,2021-03-25T04:30:55.000Z,2024-01-16T08:54:47.000Z,2021-03-25T04:30:55.000Z
CSV;

        $file = UploadedFile::fake()->createWithContent('commodity-rows.csv', $csv);

        $response = $this->post(route('rsbsa.upload.store'), [
            'file' => $file,
            'import_data' => '1',
        ], [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('history.imported_records', 1);

        $this->assertDatabaseCount('beneficiaries', 1);

        $beneficiary = Beneficiary::where('rsbsa_no', '09-72-09-005-000001')->firstOrFail();

        $this->assertSame('ACE VINCENT', $beneficiary->first_name);
        $this->assertSame('TEMPLO', $beneficiary->last_name);
        $this->assertSame('UNIDOS', $beneficiary->barangay);
        $this->assertSame('PLARIDEL', $beneficiary->municipality);
        $this->assertSame('MISAMIS OCCIDENTAL', $beneficiary->province);
        $this->assertTrue($beneficiary->is_farmer);
        $this->assertSame(2.88, (float) ($beneficiary->commodity_metrics['cacao'] ?? 0));
        $this->assertSame(5.88, (float) ($beneficiary->commodity_metrics['coconut'] ?? 0));
    }

    public function test_commodity_statistics_page_renders_fast_loading_shell(): void
    {
        $response = $this->get(route('rsbsa.commodity-statistics'));

        $response
            ->assertOk()
            ->assertSee('DA-RSBSA Basic Commodity Statistics')
            ->assertSee('Loading commodity statistics...')
            ->assertSee('refreshCommodityWorkspace().then(updateExportLink)', false);
    }

    public function test_commodity_statistics_data_returns_aggregated_metrics(): void
    {
        Beneficiary::create([
            'rsbsa_no' => '4001',
            'first_name' => 'Mila',
            'last_name' => 'Grower',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Female',
            'commodity_metrics' => ['banana' => 5, 'cacao' => 1],
        ]);

        Beneficiary::create([
            'rsbsa_no' => '4002',
            'first_name' => 'Ramon',
            'last_name' => 'Planter',
            'province' => 'Bukidnon',
            'municipality' => 'Valencia City',
            'barangay' => 'Lurugan',
            'gender' => 'Male',
            'commodity_metrics' => ['banana' => 3],
        ]);

        $response = $this->getJson(route('rsbsa.commodity-statistics.data', [
            'province' => 'Bukidnon',
            'commodities' => ['banana', 'cacao'],
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('summary.total_registry', 2)
            ->assertJsonPath('summary.commodity_tagged_records', 2)
            ->assertJsonPath('summary.tracked_commodities', 2)
            ->assertJsonPath('table.columns.0.label', 'Banana')
            ->assertJsonPath('table.columns.1.label', 'Cacao')
            ->assertJsonPath('charts.top_commodities.data.0', 8)
            ->assertJsonPath('selected_commodities.0.key', 'banana')
            ->assertJsonPath('meta.is_loading', false);
    }

    public function test_livestock_statistics_data_returns_aggregated_metrics(): void
    {
        Beneficiary::create([
            'rsbsa_no' => '5001',
            'first_name' => 'Lito',
            'last_name' => 'Rancher',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Male',
            'livestock_metrics' => ['swine' => 5, 'cattle' => 2],
        ]);

        Beneficiary::create([
            'rsbsa_no' => '5002',
            'first_name' => 'Mara',
            'last_name' => 'Keeper',
            'province' => 'Bukidnon',
            'municipality' => 'Valencia City',
            'barangay' => 'Lurugan',
            'gender' => 'Female',
            'livestock_metrics' => ['swine' => 3],
        ]);

        $response = $this->getJson(route('rsbsa.livestock-statistics.data', [
            'province' => 'Bukidnon',
            'commodities' => ['swine', 'cattle'],
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('summary.total_registry', 2)
            ->assertJsonPath('summary.commodity_tagged_records', 2)
            ->assertJsonPath('table.columns.0.label', 'Swine')
            ->assertJsonPath('table.columns.1.label', 'Cattle')
            ->assertJsonPath('charts.top_commodities.data.0', 8)
            ->assertJsonPath('selected_commodities.0.key', 'swine');
    }

    public function test_livestock_statistics_page_renders(): void
    {
        $response = $this->get(route('rsbsa.livestock-statistics'));

        $response
            ->assertOk()
            ->assertSee('DA-RSBSA LiveStock Statistics');
    }

    public function test_admin_bulk_upload_imports_multiple_files_in_merge_mode(): void
    {
        Storage::fake('local');

        $firstCsv = <<<CSV
rsbsa_no,first_name,last_name,ext_name,farmer_address_bgy,farmer_address_mun,farmer_address_prv,birthday,gender,farmer,farmworker,fisherfolk,IP,PWD,4Ps,AGRIYOUTH
2001,ALMA,ONE,,BGY1,MALAYBALAY CITY,BUKIDNON,9/20/1969,FEMALE,YES,NO,NO,NO,NO,NO,NO
CSV;

        $secondCsv = <<<CSV
rsbsa_no,first_name,last_name,ext_name,farmer_address_bgy,farmer_address_mun,farmer_address_prv,birthday,gender,farmer,farmworker,fisherfolk,IP,PWD,4Ps,AGRIYOUTH
2002,BERNARD,TWO,,BGY2,VALENCIA CITY,BUKIDNON,9/20/1969,MALE,NO,YES,NO,NO,NO,NO,NO
CSV;

        $response = $this->post('/admin/upload', [
            'files' => [
                UploadedFile::fake()->createWithContent('bulk-1.csv', $firstCsv),
                UploadedFile::fake()->createWithContent('bulk-2.csv', $secondCsv),
            ],
            'import_data' => '1',
            'import_mode' => 'merge',
            'report_profile' => 'full_registry',
        ], [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('summary.processed_files', 2)
            ->assertJsonPath('summary.imported_files', 2)
            ->assertJsonPath('summary.total_imported_records', 2)
            ->assertJsonCount(2, 'histories');

        $this->assertDatabaseCount('files', 2);
        $this->assertDatabaseCount('beneficiaries', 2);
        $this->assertDatabaseHas('beneficiaries', ['rsbsa_no' => '2001']);
        $this->assertDatabaseHas('beneficiaries', ['rsbsa_no' => '2002']);
    }

    public function test_admin_bulk_replace_import_is_rejected_for_multiple_files(): void
    {
        Storage::fake('local');

        $csv = <<<CSV
rsbsa_no,first_name,last_name,ext_name,farmer_address_bgy,farmer_address_mun,farmer_address_prv,birthday,gender,farmer,farmworker,fisherfolk,IP,PWD,4Ps,AGRIYOUTH
3001,CORA,THREE,,BGY3,MALAYBALAY CITY,BUKIDNON,9/20/1969,FEMALE,YES,NO,NO,NO,NO,NO,NO
CSV;

        $response = $this->post('/admin/upload', [
            'files' => [
                UploadedFile::fake()->createWithContent('replace-1.csv', $csv),
                UploadedFile::fake()->createWithContent('replace-2.csv', $csv),
            ],
            'import_data' => '1',
            'import_mode' => 'replace',
            'report_profile' => 'full_registry',
        ], [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('files');
    }

    public function test_resolve_all_duplicates_keeps_newest_record_per_rsbsa_number(): void
    {
        $olderAlpha = Beneficiary::create([
            'rsbsa_no' => '9001',
            'first_name' => 'Alpha Old',
            'last_name' => 'Farmer',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Male',
        ]);
        $olderAlpha->forceFill([
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subDays(3),
        ])->saveQuietly();

        $newerAlpha = Beneficiary::create([
            'rsbsa_no' => '9001',
            'first_name' => 'Alpha New',
            'last_name' => 'Farmer',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Male',
        ]);
        $newerAlpha->forceFill([
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ])->saveQuietly();

        $olderBeta = Beneficiary::create([
            'rsbsa_no' => '9002',
            'first_name' => 'Beta Old',
            'last_name' => 'Keeper',
            'province' => 'Camiguin',
            'municipality' => 'Mambajao',
            'barangay' => 'Poblacion',
            'gender' => 'Female',
        ]);
        $olderBeta->forceFill([
            'created_at' => now()->subDays(4),
            'updated_at' => now()->subDays(4),
        ])->saveQuietly();

        $newerBeta = Beneficiary::create([
            'rsbsa_no' => '9002',
            'first_name' => 'Beta New',
            'last_name' => 'Keeper',
            'province' => 'Camiguin',
            'municipality' => 'Mambajao',
            'barangay' => 'Poblacion',
            'gender' => 'Female',
        ]);
        $newerBeta->forceFill([
            'created_at' => now()->subHours(12),
            'updated_at' => now()->subHours(12),
        ])->saveQuietly();

        $response = $this->post(route('rsbsa.duplicates.resolve'));

        $response
            ->assertRedirect(route('rsbsa.duplicates'))
            ->assertSessionHas('success');

        $this->assertSame(2, Beneficiary::count());
        $this->assertDatabaseHas('beneficiaries', ['id' => $newerAlpha->id]);
        $this->assertDatabaseHas('beneficiaries', ['id' => $newerBeta->id]);
        $this->assertDatabaseMissing('beneficiaries', ['id' => $olderAlpha->id]);
        $this->assertDatabaseMissing('beneficiaries', ['id' => $olderBeta->id]);
    }

    public function test_resolve_duplicate_group_only_affects_selected_rsbsa_number(): void
    {
        $olderTarget = Beneficiary::create([
            'rsbsa_no' => '9101',
            'first_name' => 'Target Old',
            'last_name' => 'One',
            'province' => 'Bukidnon',
            'municipality' => 'Valencia City',
            'barangay' => 'Lurugan',
            'gender' => 'Female',
        ]);
        $olderTarget->forceFill([
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ])->saveQuietly();

        $newerTarget = Beneficiary::create([
            'rsbsa_no' => '9101',
            'first_name' => 'Target New',
            'last_name' => 'One',
            'province' => 'Bukidnon',
            'municipality' => 'Valencia City',
            'barangay' => 'Lurugan',
            'gender' => 'Female',
        ]);
        $newerTarget->forceFill([
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ])->saveQuietly();

        Beneficiary::create([
            'rsbsa_no' => '9102',
            'first_name' => 'Other Old',
            'last_name' => 'Two',
            'province' => 'Camiguin',
            'municipality' => 'Catarman',
            'barangay' => 'Bonbon',
            'gender' => 'Male',
        ]);

        Beneficiary::create([
            'rsbsa_no' => '9102',
            'first_name' => 'Other New',
            'last_name' => 'Two',
            'province' => 'Camiguin',
            'municipality' => 'Catarman',
            'barangay' => 'Bonbon',
            'gender' => 'Male',
        ]);

        $response = $this->post(route('rsbsa.duplicates.resolve-group'), [
            'rsbsa_no' => '9101',
        ]);

        $response
            ->assertRedirect(route('rsbsa.duplicates'))
            ->assertSessionHas('success');

        $this->assertSame(1, Beneficiary::where('rsbsa_no', '9101')->count());
        $this->assertSame(2, Beneficiary::where('rsbsa_no', '9102')->count());
        $this->assertDatabaseHas('beneficiaries', ['id' => $newerTarget->id]);
        $this->assertDatabaseMissing('beneficiaries', ['id' => $olderTarget->id]);
    }

    public function test_duplicates_page_can_display_all_duplicate_records(): void
    {
        for ($group = 1; $group <= 11; $group++) {
            Beneficiary::create([
                'rsbsa_no' => sprintf('ALL-%03d', $group),
                'first_name' => sprintf('All%02dNew', $group),
                'last_name' => 'Visible',
                'province' => 'Bukidnon',
                'municipality' => 'Malaybalay City',
                'barangay' => 'Aglayan',
                'gender' => 'Male',
            ]);

            Beneficiary::create([
                'rsbsa_no' => sprintf('ALL-%03d', $group),
                'first_name' => sprintf('All%02dOld', $group),
                'last_name' => 'Visible',
                'province' => 'Bukidnon',
                'municipality' => 'Malaybalay City',
                'barangay' => 'Aglayan',
                'gender' => 'Male',
            ]);
        }

        $paginatedResponse = $this->get(route('rsbsa.duplicates'));

        $paginatedResponse
            ->assertOk()
            ->assertSee('Display All Records')
            ->assertDontSee('All11Old');

        $allResponse = $this->get(route('rsbsa.duplicates', ['show' => 'all']));

        $allResponse
            ->assertOk()
            ->assertSee('Paginated View')
            ->assertSee('All11Old')
            ->assertSee('Showing all 22 duplicate records across 11 group(s)');
    }

    public function test_duplicates_search_displays_full_matching_group(): void
    {
        Beneficiary::create([
            'rsbsa_no' => 'SEARCH-001',
            'first_name' => 'NeedleMatch',
            'last_name' => 'Farmer',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Female',
        ]);

        Beneficiary::create([
            'rsbsa_no' => 'SEARCH-001',
            'first_name' => 'GroupPartner',
            'last_name' => 'Farmer',
            'province' => 'Bukidnon',
            'municipality' => 'Malaybalay City',
            'barangay' => 'Aglayan',
            'gender' => 'Female',
        ]);

        Beneficiary::create([
            'rsbsa_no' => 'SEARCH-002',
            'first_name' => 'OtherDuplicate',
            'last_name' => 'Farmer',
            'province' => 'Camiguin',
            'municipality' => 'Mambajao',
            'barangay' => 'Poblacion',
            'gender' => 'Male',
        ]);

        Beneficiary::create([
            'rsbsa_no' => 'SEARCH-002',
            'first_name' => 'OtherPartner',
            'last_name' => 'Farmer',
            'province' => 'Camiguin',
            'municipality' => 'Mambajao',
            'barangay' => 'Poblacion',
            'gender' => 'Male',
        ]);

        $response = $this->get(route('rsbsa.duplicates', ['search' => 'NeedleMatch']));

        $response
            ->assertOk()
            ->assertSee('NeedleMatch')
            ->assertSee('GroupPartner')
            ->assertDontSee('OtherDuplicate');
    }

    public function test_locations_endpoint_prefers_locations_from_uploaded_records(): void
    {
        Beneficiary::create([
            'rsbsa_no' => '005',
            'first_name' => 'Ena',
            'last_name' => 'Local',
            'province' => 'MISAMIS OCCIDENTAL',
            'municipality' => 'OZAMIS CITY',
            'barangay' => 'AGUADA',
            'gender' => 'Female',
            'is_farmer' => true,
        ]);

        $provincesResponse = $this->getJson(route('rsbsa.locations', [
            'type' => 'provinces',
        ]));

        $provincesResponse
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'MISAMIS OCCIDENTAL');

        $municipalitiesResponse = $this->getJson(route('rsbsa.locations', [
            'type' => 'municipalities',
            'province' => 'MISAMIS OCCIDENTAL',
        ]));

        $municipalitiesResponse
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'OZAMIS CITY');

        $barangaysResponse = $this->getJson(route('rsbsa.locations', [
            'type' => 'barangays',
            'province' => 'MISAMIS OCCIDENTAL',
            'municipality' => 'OZAMIS CITY',
        ]));

        $barangaysResponse
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'AGUADA');
    }
}
