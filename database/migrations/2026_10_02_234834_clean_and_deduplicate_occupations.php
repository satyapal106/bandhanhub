<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\Occupation;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update String References across profiles, family_details, and partner_preferences
        $stringMapping = [
            'Software Professional' => 'Software Engineer / Developer',
            'Software Engineer' => 'Software Engineer / Developer',
            'IT Professional' => 'Software Engineer / Developer',
            'Private Sector / IT' => 'Software Engineer / Developer',
            'Hardware Professional' => 'Hardware Engineer',
            
            'Doctor / Medical Practitioner' => 'Doctor',
            'Pharmacist / Healthcare Professional' => 'Pharmacist',
            
            'Teaching / Academician' => 'School Teacher',
            'Teaching / School Teacher' => 'School Teacher',
            'Teacher' => 'School Teacher',
            'College Teacher' => 'College Professor / Lecturer',
            'Other Education' => 'Education Professional',
            'Researcher' => 'Research Scholar / Scientist',
            
            'Chartered Accountant' => 'Chartered Accountant (CA)',
            'Company Secretary' => 'Company Secretary (CS)',
            'Finance Professional' => 'Accountant / Finance Professional',
            'Banker' => 'Banking Professional',

            'Civil Services' => 'Civil Services (IAS / IPS / IFS / IRS)',
            'Civil Services (IAS/IPS/IFS)' => 'Civil Services (IAS / IPS / IFS / IRS)',
            'Defense Services' => 'Defence / Armed Forces',
            'Defense / Armed Forces' => 'Defence / Armed Forces',
            'Police' => 'Police / Law Enforcement',
            'Government Job / PSU Executive' => 'Government Employee',
            'Other Government Job' => 'Government Employee',

            'Lawyer / Legal Advisor' => 'Lawyer / Advocate',
            'Lawyer' => 'Lawyer / Advocate',

            'Business / Entrepreneur' => 'Business Owner / Entrepreneur',
            'Business Owner' => 'Business Owner / Entrepreneur',
            'Entrepreneur' => 'Business Owner / Entrepreneur',
            'Business' => 'Business Owner / Entrepreneur',
            'Shop Owner' => 'Trader / Shop Owner',
            'Trader' => 'Trader / Shop Owner',
            'Freelancer' => 'Freelancer / Self-Employed',
            'Self-Employed' => 'Freelancer / Self-Employed',

            'Marketing & Sales Executive' => 'Sales & Marketing Professional',
            'Manager' => 'Project Manager',

            'Architect / Interior Designer' => 'Architect',
            'Artist / Creative Professional' => 'Artist',
            'Media / Journalist / Content Creator' => 'Journalist / Media Professional',
            'Journalist' => 'Journalist / Media Professional',
            'Media Professional' => 'Journalist / Media Professional',

            'NGO Professional' => 'Social Worker / NGO Professional',
            'Social Worker' => 'Social Worker / NGO Professional',
            'Not Working / Student' => 'Student',
            'House maker' => 'Homemaker',
            'Other' => 'Other Occupation',
        ];

        foreach ($stringMapping as $oldStr => $newStr) {
            DB::table('profiles')->where('profession', $oldStr)->update(['profession' => $newStr]);
            DB::table('family_details')->where('father_occupation', $oldStr)->update(['father_occupation' => $newStr]);
            DB::table('family_details')->where('mother_occupation', $oldStr)->update(['mother_occupation' => $newStr]);
            
            // For partner_preferences profession JSON / string update
            DB::table('partner_preferences')->where('profession', 'like', '%' . json_encode($oldStr) . '%')->get()->each(function($pref) use ($oldStr, $newStr) {
                $professions = json_decode($pref->profession, true);
                if (is_array($professions)) {
                    $updated = array_map(function($p) use ($oldStr, $newStr) {
                        return $p === $oldStr ? $newStr : $p;
                    }, $professions);
                    $updated = array_values(array_unique($updated));
                    DB::table('partner_preferences')->where('id', $pref->id)->update(['profession' => json_encode($updated)]);
                }
            });
        }

        // 2. Define the Canonical Occupations
        $canonicalStructure = [
            // IT & Technology
            ['name' => 'Software Engineer / Developer', 'category' => 'IT & Technology'],
            ['name' => 'Data Analyst', 'category' => 'IT & Technology'],
            ['name' => 'Data Scientist / AI Engineer', 'category' => 'IT & Technology'],
            ['name' => 'IT Product Manager', 'category' => 'IT & Technology'],
            ['name' => 'Business Analyst', 'category' => 'IT & Technology'],
            ['name' => 'System Administrator / DevOps', 'category' => 'IT & Technology'],
            ['name' => 'Hardware Engineer', 'category' => 'IT & Technology'],

            // Engineering
            ['name' => 'Civil Engineer', 'category' => 'Engineering'],
            ['name' => 'Mechanical Engineer', 'category' => 'Engineering'],
            ['name' => 'Electrical / Electronics Engineer', 'category' => 'Engineering'],
            ['name' => 'Engineer - Other', 'category' => 'Engineering'],

            // Healthcare
            ['name' => 'Doctor', 'category' => 'Healthcare'],
            ['name' => 'Dentist', 'category' => 'Healthcare'],
            ['name' => 'Nurse', 'category' => 'Healthcare'],
            ['name' => 'Pharmacist', 'category' => 'Healthcare'],
            ['name' => 'Physiotherapist', 'category' => 'Healthcare'],
            ['name' => 'Healthcare Professional', 'category' => 'Healthcare'],
            ['name' => 'Medical Researcher', 'category' => 'Healthcare'],

            // Education & Research
            ['name' => 'School Teacher', 'category' => 'Education & Research'],
            ['name' => 'College Professor / Lecturer', 'category' => 'Education & Research'],
            ['name' => 'Education Professional', 'category' => 'Education & Research'],
            ['name' => 'Research Scholar / Scientist', 'category' => 'Education & Research'],

            // Finance & Banking
            ['name' => 'Accountant / Finance Professional', 'category' => 'Finance & Banking'],
            ['name' => 'Chartered Accountant (CA)', 'category' => 'Finance & Banking'],
            ['name' => 'Company Secretary (CS)', 'category' => 'Finance & Banking'],
            ['name' => 'Financial Analyst / Investment Banker', 'category' => 'Finance & Banking'],
            ['name' => 'Banking Professional', 'category' => 'Finance & Banking'],

            // Government & Public Service
            ['name' => 'Civil Services (IAS / IPS / IFS / IRS)', 'category' => 'Government & Public Service'],
            ['name' => 'Government Employee', 'category' => 'Government & Public Service'],
            ['name' => 'State Government Employee', 'category' => 'Government & Public Service'],
            ['name' => 'PSU Employee', 'category' => 'Government & Public Service'],
            ['name' => 'Railway Employee', 'category' => 'Government & Public Service'],
            ['name' => 'Defence / Armed Forces', 'category' => 'Government & Public Service'],
            ['name' => 'Police / Law Enforcement', 'category' => 'Government & Public Service'],

            // Legal
            ['name' => 'Lawyer / Advocate', 'category' => 'Legal'],

            // Business & Self-Employed
            ['name' => 'Business Owner / Entrepreneur', 'category' => 'Business & Self-Employed'],
            ['name' => 'Trader / Shop Owner', 'category' => 'Business & Self-Employed'],
            ['name' => 'Manufacturer', 'category' => 'Business & Self-Employed'],
            ['name' => 'Family Business', 'category' => 'Business & Self-Employed'],
            ['name' => 'Freelancer / Self-Employed', 'category' => 'Business & Self-Employed'],

            // Corporate & Management
            ['name' => 'Project Manager', 'category' => 'Corporate & Management'],
            ['name' => 'HR Professional', 'category' => 'Corporate & Management'],
            ['name' => 'Sales & Marketing Professional', 'category' => 'Corporate & Management'],
            ['name' => 'Consultant', 'category' => 'Corporate & Management'],
            ['name' => 'Customer Support / BPO', 'category' => 'Corporate & Management'],
            ['name' => 'Other Private Job', 'category' => 'Corporate & Management'],

            // Creative, Design & Media
            ['name' => 'Architect', 'category' => 'Creative, Design & Media'],
            ['name' => 'Interior Designer', 'category' => 'Creative, Design & Media'],
            ['name' => 'Graphic Designer', 'category' => 'Creative, Design & Media'],
            ['name' => 'Fashion Designer', 'category' => 'Creative, Design & Media'],
            ['name' => 'Designer - Other', 'category' => 'Creative, Design & Media'],
            ['name' => 'Photographer', 'category' => 'Creative, Design & Media'],
            ['name' => 'Writer / Author', 'category' => 'Creative, Design & Media'],
            ['name' => 'Artist', 'category' => 'Creative, Design & Media'],
            ['name' => 'Journalist / Media Professional', 'category' => 'Creative, Design & Media'],
            ['name' => 'Content Creator / Digital Media', 'category' => 'Creative, Design & Media'],

            // Other Professions
            ['name' => 'Agriculture / Farmer', 'category' => 'Other Professions'],
            ['name' => 'Pilot / Airline Crew', 'category' => 'Other Professions'],
            ['name' => 'Merchant Navy Professional', 'category' => 'Other Professions'],
            ['name' => 'Hotel & Hospitality Professional', 'category' => 'Other Professions'],
            ['name' => 'Real Estate Professional', 'category' => 'Other Professions'],
            ['name' => 'Social Worker / NGO Professional', 'category' => 'Other Professions'],
            ['name' => 'Chartered Engineer / Technical Consultant', 'category' => 'Other Professions'],

            // Profile Status / Other
            ['name' => 'Homemaker', 'category' => 'Profile Status / Other'],
            ['name' => 'Student', 'category' => 'Profile Status / Other'],
            ['name' => 'Retired', 'category' => 'Profile Status / Other'],
            ['name' => 'Not Working', 'category' => 'Profile Status / Other'],
            ['name' => 'Other Occupation', 'category' => 'Profile Status / Other'],
        ];

        // 3. Mark all existing occupations inactive first
        DB::table('occupations')->update(['is_active' => false]);

        // 4. Update or insert canonical occupations with sort_order
        $sortOrder = 1;
        $canonicalNames = [];
        foreach ($canonicalStructure as $item) {
            $name = $item['name'];
            $canonicalNames[] = $name;

            $existing = DB::table('occupations')->where('name', $name)->first();
            if ($existing) {
                DB::table('occupations')->where('id', $existing->id)->update([
                    'category'   => $item['category'],
                    'is_active'  => true,
                    'sort_order' => $sortOrder++,
                    'deleted_at' => null
                ]);
            } else {
                DB::table('occupations')->insert([
                    'name'       => $name,
                    'category'   => $item['category'],
                    'is_active'  => true,
                    'sort_order' => $sortOrder++,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 5. Soft-delete duplicate occupations that are not in the canonical list
        DB::table('occupations')->whereNotIn('name', $canonicalNames)->update([
            'is_active'  => false,
            'deleted_at' => now()
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('occupations')->update(['is_active' => true, 'deleted_at' => null]);
    }
};
