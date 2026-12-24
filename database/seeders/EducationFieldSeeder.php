<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Qualification;
use App\Models\EducationField;
use Illuminate\Support\Facades\DB;

class EducationFieldSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        EducationField::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $streamsMap = [
            '10th' => [
                'General / State Board',
                'CBSE Board',
                'ICSE Board',
                'National Open School (NIOS)',
                'Other Board'
            ],
            '12th' => [
                'Science (PCM - Physics, Chemistry, Math)',
                'Science (PCB - Physics, Chemistry, Biology)',
                'Science (PCMB)',
                'Commerce',
                'Arts / Humanities',
                'Vocational Studies',
                'Other Stream'
            ],
            'ITI' => [
                'Electrician',
                'Fitter',
                'Motor Mechanic',
                'Turner',
                'Welder',
                'COPA (Computer Operator)',
                'Draughtsman (Civil / Mech)',
                'Electronics Mechanic',
                'Machinist',
                'Instrument Mechanic',
                'Refrigeration & AC Mechanic',
                'Other ITI Trade'
            ],
            'Diploma' => [
                'Polytechnic / Civil Engineering Diploma',
                'Polytechnic / Mechanical Engineering Diploma',
                'Polytechnic / Electrical Engineering Diploma',
                'Polytechnic / Computer Science / IT Diploma',
                'Polytechnic / Electronics & Comm. Diploma',
                'Diploma in Pharmacy (D.Pharm)',
                'Diploma in Nursing (GNM / ANM)',
                'Diploma in Computer Applications (DCA / ADCA)',
                'Diploma in Hotel Management & Catering',
                'Diploma in Fashion & Apparel Design',
                'Diploma in Interior Design',
                'Diploma in Elementary Education (D.El.Ed / D.Ed)',
                'Diploma in Architecture',
                'Other Diploma'
            ],
            "Bachelor's Degree" => [
                'B.Tech / B.E. (Computer Science / IT)',
                'B.Tech / B.E. (Mechanical Engineering)',
                'B.Tech / B.E. (Civil Engineering)',
                'B.Tech / B.E. (Electronics & Comm.)',
                'B.Tech / B.E. (Electrical Engineering)',
                'B.Tech / B.E. (Chemical / Biotech / Other)',
                'B.Sc (Physics / Chemistry / Math / Bio)',
                'B.Sc (Computer Science / IT)',
                'B.Sc (Agriculture / Biotechnology)',
                'B.Com (General / Honors / Finance)',
                'B.A. (Arts / Humanities / Social Sciences)',
                'B.B.A. / B.M.S. (Management)',
                'B.C.A. (Computer Applications)',
                'M.B.B.S. (Medicine & Surgery)',
                'B.D.S. (Dental Surgery)',
                'B.Pharm (Pharmacy)',
                'B.Arch (Architecture)',
                'LL.B. / Integrated Law (B.A. LL.B)',
                'B.Ed (Bachelor of Education)',
                'B.Des / B.F.A. (Design & Fine Arts)',
                'B.A.M.S. / B.H.M.S. (Ayurveda / Homeopathy)',
                'B.Sc Nursing / Allied Health Sciences',
                'B.H.M. (Hotel Management)',
                'B.J.M.C. (Journalism & Mass Comm)',
                'Other Bachelor\'s Degree'
            ],
            "Master's Degree" => [
                'M.Tech / M.E. (Computer Science / IT)',
                'M.Tech / M.E. (Mechanical / Civil / Electrical)',
                'M.Tech / M.E. (Electronics / VLSI / Other)',
                'M.Sc (Physics / Chemistry / Math / Life Sciences)',
                'M.Sc (Computer Science / IT / Data Science)',
                'M.Com (Finance / Accounting / Economics)',
                'M.A. (English / Psychology / Economics / Arts)',
                'M.B.A. / P.G.D.M. (Finance / Marketing / HR / Ops)',
                'M.C.A. (Master of Computer Applications)',
                'M.D. / M.S. (Doctor of Medicine / Surgery)',
                'M.D.S. (Master of Dental Surgery)',
                'M.Pharm (Master of Pharmacy)',
                'M.Arch (Master of Architecture)',
                'LL.M. (Master of Laws)',
                'M.Ed (Master of Education)',
                'M.Des / M.F.A. (Master of Design / Fine Arts)',
                'M.H.M. (Hospitality Management)',
                'M.J.M.C. (Journalism & Mass Comm)',
                'Other Master\'s Degree'
            ],
            'Postgraduate Diploma' => [
                'PGDCA (Post Graduate Diploma in Computer Applications)',
                'PGDM (Post Graduate Diploma in Management)',
                'PGD in Journalism & Mass Communication',
                'PGD in Data Science & Artificial Intelligence',
                'PGD in Clinical Research & Healthcare',
                'PGD in Financial Management & Banking',
                'PGD in Supply Chain & Logistics',
                'PGD in Digital Marketing',
                'Other PG Diploma'
            ],
            'Professional Degree' => [
                'C.A. (Chartered Accountant)',
                'C.S. (Company Secretary)',
                'C.M.A. / I.C.W.A. (Cost & Management Accountant)',
                'C.F.A. (Chartered Financial Analyst)',
                'Actuary / Actuarial Science Certification',
                'Certified Financial Planner (CFP)',
                'Other Professional Qualification'
            ],
            'M.Phil' => [
                'M.Phil in Science / Life Sciences',
                'M.Phil in Arts / Literature / Humanities',
                'M.Phil in Social Sciences & Psychology',
                'M.Phil in Commerce & Management',
                'M.Phil in Education',
                'Other M.Phil Field'
            ],
            'Ph.D.' => [
                'Ph.D. in Engineering & Technology',
                'Ph.D. in Computer Science & Artificial Intelligence',
                'Ph.D. in Science / Physical & Chemical Sciences',
                'Ph.D. in Life Sciences & Biotechnology',
                'Ph.D. in Medical & Health Sciences',
                'Ph.D. in Commerce & Management Studies',
                'Ph.D. in Arts, Humanities & Social Sciences',
                'Ph.D. in Law & Legal Studies',
                'Ph.D. in Education',
                'Other Ph.D. Research Field'
            ],
            'Other' => [
                'General / Other Field'
            ]
        ];

        foreach ($streamsMap as $qualificationName => $streams) {
            $qualification = Qualification::where('name', $qualificationName)->first();
            if (!$qualification) {
                $qualification = Qualification::create(['name' => $qualificationName, 'is_active' => true]);
            }

            $sortOrder = 1;
            foreach ($streams as $streamName) {
                EducationField::create([
                    'qualification_id' => $qualification->id,
                    'name'             => $streamName,
                    'is_active'        => true,
                    'sort_order'       => $sortOrder++,
                ]);
            }
        }
    }
}