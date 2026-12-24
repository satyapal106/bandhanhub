<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Occupation;

class OccupationSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'IT & Technology' => [
                'Software Engineer / Developer',
                'Full Stack / Mobile Developer',
                'Data Analyst',
                'Data Scientist / AI Engineer',
                'Cloud / DevOps Engineer',
                'Cybersecurity Specialist',
                'UI / UX Designer',
                'IT Product Manager',
                'Business Analyst',
                'System Administrator / DevOps',
                'Hardware Engineer',
            ],
            'Engineering' => [
                'Civil Engineer',
                'Mechanical Engineer',
                'Electrical / Electronics Engineer',
                'Chemical / Industrial Engineer',
                'Aerospace / Automobile Engineer',
                'Engineer - Other',
            ],
            'Healthcare' => [
                'Doctor',
                'Dentist',
                'Nurse',
                'Pharmacist',
                'Physiotherapist',
                'Veterinary Doctor',
                'Medical Lab Technician',
                'Healthcare Professional',
                'Medical Researcher',
            ],
            'Education & Research' => [
                'School Teacher',
                'College Professor / Lecturer',
                'Education Professional',
                'Research Scholar / Scientist',
            ],
            'Finance & Banking' => [
                'Accountant / Finance Professional',
                'Chartered Accountant (CA)',
                'Company Secretary (CS)',
                'Cost Accountant (CMA)',
                'Financial Analyst / Investment Banker',
                'Bank Manager / PO',
                'Banking Professional',
                'Insurance / Audit Professional',
            ],
            'Government & Public Service' => [
                'Civil Services (IAS / IPS / IFS / IRS)',
                'Government Employee',
                'State Government Employee',
                'PSU Employee',
                'Railway Employee',
                'Defence / Armed Forces',
                'Police / Law Enforcement',
            ],
            'Legal' => [
                'Lawyer / Advocate',
                'Judge / Judicial Officer',
                'Legal Advisor / Corporate Counsel',
            ],
            'Business & Self-Employed' => [
                'Business Owner / Entrepreneur',
                'Startup Founder',
                'Trader / Shop Owner',
                'Manufacturer',
                'Family Business',
                'Freelancer / Self-Employed',
                'Contractor / Builder',
            ],
            'Corporate & Management' => [
                'Project Manager',
                'Operations / Supply Chain Manager',
                'HR Professional',
                'Sales & Marketing Professional',
                'Digital Marketing Specialist',
                'Consultant',
                'Customer Support / BPO',
                'Other Private Job',
            ],
            'Creative, Design & Media' => [
                'Architect',
                'Interior Designer',
                'Graphic Designer',
                'Fashion Designer',
                'Designer - Other',
                'Photographer',
                'Writer / Author',
                'Artist',
                'Journalist / Media Professional',
                'Content Creator / Digital Media',
            ],
            'Other Professions' => [
                'Agriculture / Farmer',
                'Pilot / Airline Crew',
                'Merchant Navy Professional',
                'Hotel & Hospitality Professional',
                'Chef / Culinary Professional',
                'Event & Wedding Planner',
                'Real Estate Professional',
                'Sports Person / Fitness Coach',
                'Social Worker / NGO Professional',
                'Priest / Spiritual Guide',
                'Chartered Engineer / Technical Consultant',
            ],
            'Profile Status / Other' => [
                'Homemaker',
                'Student',
                'Retired',
                'Not Working',
                'Other',
            ]
        ];

        $allCanonicalNames = [];
        foreach ($categories as $cat => $occupations) {
            $allCanonicalNames = array_merge($allCanonicalNames, $occupations);
        }

        Occupation::whereNotIn('name', $allCanonicalNames)->update(['is_active' => false]);

        $sortOrder = 1;
        foreach ($categories as $categoryName => $occupations) {
            foreach ($occupations as $occName) {
                Occupation::withTrashed()->updateOrCreate(
                    ['name' => $occName],
                    [
                        'category'   => $categoryName,
                        'is_active'  => true,
                        'sort_order' => $sortOrder++,
                        'deleted_at' => null,
                    ]
                );
            }
        }
    }
}