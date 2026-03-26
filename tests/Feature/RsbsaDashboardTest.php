<?php

namespace Tests\Feature;

use App\Models\Beneficiary;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
