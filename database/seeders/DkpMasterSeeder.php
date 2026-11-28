<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\FacilityType;
use App\Models\Facility;
use App\Models\Holiday;
use App\Models\TrainingProgram;
use Illuminate\Database\Seeder;

final class DkpMasterSeeder extends Seeder
{
    public function run(): void
    {
        $programs = [
            ['code' => 'BST', 'name' => 'Basic Safety Training (Keselamatan Dasar bagi Pelaut)', 'category' => 'Keselamatan Dasar & Survival', 'stcw_reference' => 'STCW Code Section A-VI/1 & Res. MSC.560(108)', 'imo_model_course' => 'IMO Model Course 1.13, 1.19, 1.20, 1.21', 'standard_days' => 9],
            ['code' => 'AFF', 'name' => 'Advanced Fire Fighting (Pemadaman Kebakaran Tingkat Lanjut)', 'category' => 'Pemadaman Kebakaran', 'stcw_reference' => 'STCW Code Section A-VI/3', 'imo_model_course' => 'IMO Model Course 2.03', 'standard_days' => 5],
            ['code' => 'SAT', 'name' => 'Security Awareness Training (Kesadaran Keamanan Kapal)', 'category' => 'Keamanan Maritim', 'stcw_reference' => 'STCW Code Section A-VI/6-1', 'imo_model_course' => 'IMO Model Course 3.27', 'standard_days' => 1],
            ['code' => 'SDSD', 'name' => 'Seafarers with Designated Security Duties', 'category' => 'Keamanan Maritim', 'stcw_reference' => 'STCW Code Section A-VI/6-2', 'imo_model_course' => 'IMO Model Course 3.26', 'standard_days' => 2],
            ['code' => 'MFA', 'name' => 'Medical First Aid (Pertolongan Pertama Medis)', 'category' => 'Kesehatan & Medis Pelayaran', 'stcw_reference' => 'STCW Code Section A-VI/4-1', 'imo_model_course' => 'IMO Model Course 1.14', 'standard_days' => 4],
            ['code' => 'MC', 'name' => 'Medical Care (Perawatan Medis di Atas Kapal)', 'category' => 'Kesehatan & Medis Pelayaran', 'stcw_reference' => 'STCW Code Section A-VI/4-2', 'imo_model_course' => 'IMO Model Course 1.15', 'standard_days' => 6],
            ['code' => 'BTOCT', 'name' => 'Basic Training for Oil and Chemical Tanker Cargo Operations', 'category' => 'Kapal Tanker & Gas', 'stcw_reference' => 'STCW Code Section A-V/1-1-1', 'imo_model_course' => 'IMO Model Course 1.01', 'standard_days' => 5],
            ['code' => 'ATOT', 'name' => 'Advanced Training for Oil Tanker Cargo Operations', 'category' => 'Kapal Tanker & Gas', 'stcw_reference' => 'STCW Code Section A-V/1-1-2', 'imo_model_course' => 'IMO Model Course 1.02', 'standard_days' => 5],
            ['code' => 'ATCT', 'name' => 'Advanced Training for Chemical Tanker Cargo Operations', 'category' => 'Kapal Tanker & Gas', 'stcw_reference' => 'STCW Code Section A-V/1-1-3', 'imo_model_course' => 'IMO Model Course 1.04', 'standard_days' => 5],
            ['code' => 'BTLGT', 'name' => 'Basic Training for Liquefied Gas Tanker Cargo Operations', 'category' => 'Kapal Tanker & Gas', 'stcw_reference' => 'STCW Code Section A-V/1-2-1', 'imo_model_course' => 'IMO Model Course 1.05', 'standard_days' => 5],
            ['code' => 'ATLGTCO', 'name' => 'Advanced Training for Liquefied Gas Tanker Cargo Operations', 'category' => 'Kapal Tanker & Gas', 'stcw_reference' => 'STCW Code Section A-V/1-2-2', 'imo_model_course' => 'IMO Model Course 1.06', 'standard_days' => 5],
            ['code' => 'RADAR_OP', 'name' => 'RADAR Navigation, Radar Plotting & Use of ARPA (Operational Level)', 'category' => 'Navigasi & Simulator', 'stcw_reference' => 'STCW Code Section A-II/1', 'imo_model_course' => 'IMO Model Course 1.07', 'standard_days' => 5],
            ['code' => 'RADAR_MGMT', 'name' => 'RADAR, ARPA, Bridge Teamwork & SAR (Management Level)', 'category' => 'Navigasi & Simulator', 'stcw_reference' => 'STCW Code Section A-II/2', 'imo_model_course' => 'IMO Model Course 1.08', 'standard_days' => 5],
            ['code' => 'ECDIS', 'name' => 'Operational Use of Electronic Chart Display and Information Systems (ECDIS)', 'category' => 'Navigasi & Simulator', 'stcw_reference' => 'STCW Code Section A-II/1 & A-II/2', 'imo_model_course' => 'IMO Model Course 1.27', 'standard_days' => 5],
            ['code' => 'BRM', 'name' => 'Bridge Resource Management (BRM)', 'category' => 'Navigasi & Simulator', 'stcw_reference' => 'STCW Code Section A-II/1 & B-VIII/2', 'imo_model_course' => 'IMO Model Course 1.22', 'standard_days' => 4],
            ['code' => 'ERM', 'name' => 'Engine Room Resource Management (ERM)', 'category' => 'Mesin & Kamar Mesin', 'stcw_reference' => 'STCW Code Section A-III/1 & B-VIII/2', 'imo_model_course' => 'IMO Model Course 7.04 / ERM', 'standard_days' => 4],
            ['code' => 'ERS', 'name' => 'Engine Room Simulator (ERS)', 'category' => 'Mesin & Kamar Mesin', 'stcw_reference' => 'STCW Code Section A-III/1 & A-III/2', 'imo_model_course' => 'IMO Model Course 2.07', 'standard_days' => 5],
            ['code' => 'SSO', 'name' => 'Ship Security Officer (SSO)', 'category' => 'Keamanan Maritim', 'stcw_reference' => 'STCW Code Section A-VI/5', 'imo_model_course' => 'IMO Model Course 3.19', 'standard_days' => 3],
            ['code' => 'PSCRB', 'name' => 'Proficiency in Survival Craft and Rescue Boats (other than Fast Rescue Boats)', 'category' => 'Keselamatan Dasar & Survival', 'stcw_reference' => 'STCW Code Section A-VI/2-1', 'imo_model_course' => 'IMO Model Course 1.23', 'standard_days' => 5],
            ['code' => 'CMT', 'name' => 'Crowd Management Training (Kapal Penumpang)', 'category' => 'Keselamatan Kapal Penumpang', 'stcw_reference' => 'STCW Code Section A-V/2-1', 'imo_model_course' => 'IMO Model Course 1.41', 'standard_days' => 2],
            ['code' => 'CMHBT', 'name' => 'Crisis Management and Human Behaviour Training', 'category' => 'Keselamatan Kapal Penumpang', 'stcw_reference' => 'STCW Code Section A-V/2-2', 'imo_model_course' => 'IMO Model Course 1.42', 'standard_days' => 3],
            ['code' => 'IMDG', 'name' => 'International Maritime Dangerous Goods (IMDG Code)', 'category' => 'Muatan Berbahaya & Regulasi', 'stcw_reference' => 'STCW Code Section B-V/b', 'imo_model_course' => 'IMO Model Course 1.10', 'standard_days' => 3],
            ['code' => 'GOC_GMDSS', 'name' => 'General Operator Certificate - GMDSS', 'category' => 'Komunikasi Maritim', 'stcw_reference' => 'STCW Code Section A-IV/2', 'imo_model_course' => 'IMO Model Course 1.25', 'standard_days' => 10],
            ['code' => 'ISM_CODE', 'name' => 'International Safety Management (ISM) Code', 'category' => 'Manajemen Keselamatan', 'stcw_reference' => 'SOLAS Chapter IX / ISM Code', 'imo_model_course' => 'IMO ISM Implementation', 'standard_days' => 3],
            ['code' => 'TOWING_MASTER', 'name' => 'Towing Master & Penanganan Kapal Tunda', 'category' => 'Operasional Khusus', 'stcw_reference' => 'STCW Code & IMO MSC/Circ.884', 'imo_model_course' => 'Poltekpel Barombong Curriculum', 'standard_days' => 4],
            ['code' => 'RATING_DECK_PEMBENTUKAN', 'name' => 'Rating Forming Part of a Navigational Watch (Pembentukan)', 'category' => 'Rating & Able Seafarer', 'stcw_reference' => 'STCW Code Section A-II/4', 'imo_model_course' => 'IMO Model Course 7.10', 'standard_days' => 10],
            ['code' => 'RATING_ENGINE_PEMBENTUKAN', 'name' => 'Rating Forming Part of an Engineering Watch (Pembentukan)', 'category' => 'Rating & Able Seafarer', 'stcw_reference' => 'STCW Code Section A-III/4', 'imo_model_course' => 'IMO Model Course 7.11', 'standard_days' => 10],
            ['code' => 'RATING_DECK_PENINGKATAN', 'name' => 'Rating Deck (Peningkatan)', 'category' => 'Rating & Able Seafarer', 'stcw_reference' => 'STCW Code Section A-II/4', 'imo_model_course' => 'IMO Model Course 7.10', 'standard_days' => 6],
            ['code' => 'RATING_ENGINE_PENINGKATAN', 'name' => 'Rating Engine (Peningkatan)', 'category' => 'Rating & Able Seafarer', 'stcw_reference' => 'STCW Code Section A-III/4', 'imo_model_course' => 'IMO Model Course 7.11', 'standard_days' => 6],
            ['code' => 'ABLE_DECK', 'name' => 'Able Seafarer Deck', 'category' => 'Rating & Able Seafarer', 'stcw_reference' => 'STCW Code Section A-II/5', 'imo_model_course' => 'IMO Model Course 7.10 (Able)', 'standard_days' => 8],
            ['code' => 'ABLE_ENGINE', 'name' => 'Able Seafarer Engine', 'category' => 'Rating & Able Seafarer', 'stcw_reference' => 'STCW Code Section A-III/5', 'imo_model_course' => 'IMO Model Course 7.11 (Able)', 'standard_days' => 8],
        ];

        foreach ($programs as $program) {
            TrainingProgram::query()->updateOrCreate(
                ['code' => $program['code']],
                [
                    ...$program,
                    'description' => "Program Diklat Keterampilan Pelaut (DKP) Non-Revalidasi {$program['name']} Poltekpel Barombong sesuai standar {$program['stcw_reference']}.",
                    'is_active' => true,
                ]
            );
        }

        $facilities = [
            ['code' => 'RKL-01', 'name' => 'Ruang Kelas Maritim 101 (Gedung Utama)', 'type' => FacilityType::RuangKelas, 'capacity' => 36, 'location' => 'Gedung Akademik Lantai 1'],
            ['code' => 'RKL-02', 'name' => 'Ruang Kelas Maritim 102 (Gedung Utama)', 'type' => FacilityType::RuangKelas, 'capacity' => 36, 'location' => 'Gedung Akademik Lantai 1'],
            ['code' => 'RKL-03', 'name' => 'Ruang Kelas Maritim 201 (Gedung DKP)', 'type' => FacilityType::RuangKelas, 'capacity' => 32, 'location' => 'Gedung Diklat Lantai 2'],
            ['code' => 'KLM-01', 'name' => 'Kolam Latih & Peluncuran Sekoci (Survival Pool)', 'type' => FacilityType::KolamLatih, 'capacity' => 30, 'location' => 'Area Pelabuhan Latih Poltekpel Barombong'],
            ['code' => 'FGD-01', 'name' => 'Fire Ground & Smoke Chamber Training Unit', 'type' => FacilityType::FireGround, 'capacity' => 24, 'location' => 'Lapangan Fire Fighting Timur'],
            ['code' => 'LAB-P3K', 'name' => 'Laboratorium P3K & Keperawatan Medis Kapal', 'type' => FacilityType::LabMedis, 'capacity' => 24, 'location' => 'Gedung Kesehatan & Lab Medis'],
            ['code' => 'FMBS-01', 'name' => 'Full Mission Bridge Simulator (360° Visual)', 'type' => FacilityType::FullMissionBridgeSimulator, 'capacity' => 16, 'location' => 'Gedung Simulator Lantai 2'],
            ['code' => 'ERS-01', 'name' => 'Engine Room Simulator (ERS)', 'type' => FacilityType::EngineRoomSimulator, 'capacity' => 16, 'location' => 'Gedung Simulator Lantai 1'],
            ['code' => 'LAB-GMDSS', 'name' => 'Laboratorium GMDSS, RADAR/ARPA & ECDIS', 'type' => FacilityType::LabGmdssEcdis, 'capacity' => 24, 'location' => 'Gedung Simulator Lantai 3'],
        ];

        foreach ($facilities as $facility) {
            Facility::query()->updateOrCreate(
                ['code' => $facility['code']],
                [
                    ...$facility,
                    'is_active' => true,
                ]
            );
        }

        $holidays = [
            ['date' => '2026-12-24', 'name' => 'Cuti Bersama Hari Raya Natal 2026', 'is_national_holiday' => true],
            ['date' => '2026-12-25', 'name' => 'Hari Raya Natal 2026', 'is_national_holiday' => true],
            ['date' => '2027-01-01', 'name' => 'Tahun Baru Masehi 2027', 'is_national_holiday' => true],
        ];

        foreach ($holidays as $holiday) {
            $existing = Holiday::query()->whereDate('date', $holiday['date'])->first();
            if ($existing !== null) {
                $existing->update($holiday);
            } else {
                Holiday::query()->create($holiday);
            }
        }
    }
}
