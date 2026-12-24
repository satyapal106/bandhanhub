<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Country;
use App\Models\State;
use App\Models\City;

class LocationDataSeeder extends Seeder
{
    public function run(): void
    {
        $countriesData = [
            [
                'name' => 'India',
                'code' => 'IN',
                'phone_code' => '+91',
                'sort_order' => 1,
                'states' => [
                    'Andhra Pradesh' => ['Visakhapatnam', 'Vijayawada', 'Guntur', 'Tirupati', 'Nellore', 'Kakinada', 'Kurnool', 'Rajahmundry', 'Kadapa', 'Anantapur'],
                    'Arunachal Pradesh' => [
                        'Anjaw', 'Bichom', 'Changlang', 'Dibang Valley', 'East Kameng', 'East Siang',
                        'Itanagar Capital Complex', 'Kamle', 'Kra Daadi', 'Kurung Kumey', 'Lepa Rada', 'Lohit',
                        'Longding', 'Lower Dibang Valley', 'Lower Siang', 'Lower Subansiri', 'Namsai', 'Pakke-Kessang',
                        'Papum Pare', 'Shi-Yomi', 'Siang', 'Tawang', 'Tirap', 'Upper Siang',
                        'Upper Subansiri', 'West Kameng', 'West Siang', 'Keyi Panyor'
                    ],
                    'Assam' => [
                        'Baksa', 'Bajali', 'Barpeta', 'Biswanath', 'Bongaigaon', 'Cachar',
                        'Charaideo', 'Chirang', 'Darrang', 'Dhemaji', 'Dhubri', 'Dibrugarh',
                        'Dima Hasao', 'Goalpara', 'Golaghat', 'Hailakandi', 'Hojai', 'Jorhat',
                        'Kamrup', 'Kamrup Metropolitan', 'Karbi Anglong', 'Karimganj', 'Kokrajhar',
                        'Lakhimpur', 'Majuli', 'Morigaon', 'Nagaon', 'Nalbari', 'Sivasagar',
                        'Sonitpur', 'South Salmara-Mankachar', 'Tamulpur', 'Tinsukia', 'Udalguri',
                        'West Karbi Anglong'
                    ],
                    'Bihar' => [
                        'Araria', 'Arwal', 'Aurangabad', 'Banka', 'Begusarai', 'Bhagalpur',
                        'Bhojpur', 'Buxar', 'Darbhanga', 'East Champaran', 'Gaya', 'Gopalganj',
                        'Jamui', 'Jehanabad', 'Kaimur (Bhabua)', 'Katihar', 'Khagaria', 'Kishanganj',
                        'Lakhisarai', 'Madhepura', 'Madhubani', 'Munger', 'Muzaffarpur', 'Nalanda',
                        'Nawada', 'Patna', 'Purnia', 'Rohtas', 'Saharsa', 'Samastipur',
                        'Saran', 'Sheikhpura', 'Sheohar', 'Sitamarhi', 'Siwan', 'Supaul',
                        'Vaishali', 'West Champaran'
                    ],
                    'Chhattisgarh' => [
                        'Balod', 'Baloda Bazar-Bhatapara', 'Balrampur-Ramanujganj', 'Bastar',
                        'Bemetara', 'Bijapur', 'Bilaspur', 'Dantewada', 'Dhamtari', 'Durg',
                        'Gariaband', 'Gaurela-Pendra-Marwahi', 'Janjgir-Champa', 'Jashpur',
                        'Kabirdham', 'Kanker', 'Kondagaon', 'Korba', 'Korea',
                        'Khairagarh-Chhuikhadan-Gandai', 'Mahasamund',
                        'Manendragarh-Chirmiri-Bharatpur', 'Mohla-Manpur-Ambagarh Chowki',
                        'Mungeli', 'Narayanpur', 'Raigarh', 'Raipur', 'Rajnandgaon', 'Sakti',
                        'Sarangarh-Bilaigarh', 'Sukma', 'Surajpur', 'Surguja'
                    ],
                    'Goa' => [
                        'Panaji (Panjim)', 'Vasco da Gama', 'Margao (Madgaon)', 'Mapusa', 'Ponda',
                        'Porvorim', 'Bicholim', 'Calangute', 'Candolim', 'Curchorem',
                        'Canacona', 'Quepem', 'Cuncolim', 'Sanquelim', 'Valpoi',
                        'Pernem', 'Sanguem', 'Chicalim', 'Assagao', 'Arambol',
                        'Anjuna', 'Benaulim', 'Colva', 'Dona Paula'
                    ],
                    'Gujarat' => [
                        'Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Gandhinagar', 'Bhavnagar',
                        'Jamnagar', 'Junagadh', 'Anand', 'Nadiad', 'Bharuch', 'Vapi',
                        'Navsari', 'Mehsana', 'Morbi', 'Porbandar', 'Bhuj', 'Gandhidham',
                        'Palanpur', 'Patan', 'Surendranagar', 'Amreli', 'Botad', 'Dahod',
                        'Godhra', 'Himmatnagar', 'Modasa', 'Deesa', 'Veraval', 'Somnath',
                        'Dwarka', 'Kalol', 'Sanand', 'Dholka', 'Kadi', 'Visnagar',
                        'Unjha', 'Wadhwan', 'Gondal', 'Jetpur', 'Dhoraji', 'Wankaner',
                        'Ankleshwar', 'Dahej', 'Vyara', 'Bardoli', 'Bilimora', 'Chhota Udaipur',
                        'Mandvi'
                    ],
                    'Haryana' => [
                        'Gurugram (Gurgaon)', 'Faridabad', 'Panipat', 'Ambala', 'Hisar',
                        'Karnal', 'Rohtak', 'Sonipat', 'Yamunanagar', 'Panchkula',
                        'Bhiwani', 'Sirsa', 'Rewari', 'Palwal', 'Jind',
                        'Kaithal', 'Kurukshetra', 'Fatehabad', 'Jhajjar', 'Narnaul',
                        'Bahadurgarh', 'Thanesar', 'Hansi', 'Tohana', 'Dabwali',
                        'Narwana', 'Gohana', 'Samalkha', 'Shahabad', 'Jagadhri',
                        'Pinjore', 'Kalka', 'Nuh', 'Firozpur Jhirka', 'Tauru',
                        'Kosli', 'Mahendragarh', 'Charkhi Dadri', 'Loharu', 'Safidon'
                    ],
                    'Himachal Pradesh' => [
                        'Shimla', 'Dharamshala', 'Solan', 'Mandi', 'Kullu', 'Manali',
                        'Hamirpur', 'Una', 'Bilaspur', 'Chamba', 'Nahan', 'Baddi',
                        'Nalagarh', 'Paonta Sahib', 'Sundarnagar', 'Kangra', 'Palampur',
                        'Dalhousie', 'Kasauli', 'Rampur', 'Rohru', 'Theog', 'Chail',
                        'Kufri', 'Reckong Peo', 'Kalpa', 'Keylong', 'Karsog',
                        'Jogindernagar', 'Sarkaghat', 'Ghumarwin', 'Nurpur', 'Dehra',
                        'Baijnath', 'Bhuntar', 'Banjar', 'Anni', 'Arki', 'Rajgarh', 'Gagret'
                    ],
                    'Jharkhand' => [
                        'Ranchi', 'Jamshedpur', 'Dhanbad', 'Bokaro Steel City', 'Deoghar',
                        'Hazaribagh', 'Giridih', 'Ramgarh', 'Dumka', 'Phusro',
                        'Medininagar (Daltonganj)', 'Chirkunda', 'Chaibasa', 'Sahibganj', 'Pakur',
                        'Godda', 'Garhwa', 'Latehar', 'Lohardaga', 'Gumla',
                        'Simdega', 'Khunti', 'Jhumri Telaiya', 'Koderma', 'Chatra',
                        'Ghatshila', 'Chakradharpur', 'Adityapur', 'Mihijam', 'Jamtara',
                        'Basukinath', 'Madhupur', 'Sarath', 'Rajmahal', 'Dumri',
                        'Barhi', 'Bundu', 'Patratu', 'Hussainabad'
                    ],
                    'Karnataka' => [
                        'Bengaluru (Bangalore)', 'Mysuru (Mysore)', 'Mangaluru (Mangalore)',
                        'Hubballi (Hubli)', 'Dharwad', 'Belagavi (Belgaum)',
                        'Kalaburagi (Gulbarga)', 'Davanagere', 'Ballari (Bellary)',
                        'Shivamogga (Shimoga)', 'Tumakuru (Tumkur)', 'Udupi',
                        'Vijayapura (Bijapur)', 'Raichur', 'Hassan', 'Bidar',
                        'Chitradurga', 'Kolar', 'Mandya', 'Chikkaballapur',
                        'Chikkamagaluru', 'Kodagu (Madikeri)', 'Bagalkot', 'Gadag',
                        'Haveri', 'Koppal', 'Yadgir', 'Ramanagara', 'Chamarajanagar',
                        'Karwar', 'Sirsi', 'Hospet (Hosapete)', 'Gokak', 'Bhadravati',
                        'Sagara', 'Kundapura', 'Moodbidri', 'Puttur', 'Bantwal', 'Dandeli'
                    ],
                    'Kerala' => [
                        'Thiruvananthapuram (Trivandrum)', 'Kochi (Cochin)', 'Kozhikode (Calicut)',
                        'Kollam (Quilon)', 'Thrissur', 'Kannur', 'Alappuzha (Alleppey)',
                        'Kottayam', 'Palakkad', 'Malappuram', 'Kasaragod', 'Idukki',
                        'Pathanamthitta', 'Wayanad', 'Varkala', 'Thalassery', 'Guruvayur',
                        'Changanassery', 'Perumbavoor', 'Aluva', 'Muvattupuzha',
                        'Kothamangalam', 'Neyyattinkara', 'Attingal', 'Nedumangad', 'Punalur',
                        'Karunagappally', 'Kayamkulam', 'Cherthala', 'Chengannur', 'Adoor',
                        'Thiruvalla', 'Erattupetta', 'Chavakkad', 'Kodungallur',
                        'Irinjalakuda', 'Kunnamkulam', 'Ottapalam', 'Shoranur', 'Manjeri',
                        'Tirur', 'Perinthalmanna', 'Nilambur', 'Koyilandy', 'Vadakara',
                        'Payyannur', 'Taliparamba', 'Kanhangad', 'Kalpetta'
                    ],
                    'Madhya Pradesh' => [
                        'Bhopal', 'Indore', 'Jabalpur', 'Gwalior', 'Ujjain', 'Sagar',
                        'Rewa', 'Satna', 'Ratlam', 'Dewas', 'Katni', 'Singrauli',
                        'Burhanpur', 'Khandwa', 'Chhindwara', 'Vidisha', 'Morena',
                        'Bhind', 'Shivpuri', 'Guna', 'Damoh', 'Mandsaur', 'Neemuch',
                        'Sehore', 'Raisen', 'Hoshangabad (Narmadapuram)', 'Betul',
                        'Itarsi', 'Seoni', 'Balaghat', 'Mandla', 'Shahdol', 'Anuppur',
                        'Umaria', 'Sidhi', 'Panna', 'Chhatarpur', 'Tikamgarh', 'Datia',
                        'Khargone', 'Barwani', 'Dhar', 'Jhabua', 'Alirajpur',
                        'Shajapur', 'Agar Malwa', 'Harda', 'Ashoknagar', 'Rajgarh', 'Dindori'
                    ],
                    'Maharashtra' => [
                        'Mumbai', 'Pune', 'Nagpur', 'Nashik', 'Thane', 'Navi Mumbai',
                        'Aurangabad (Chhatrapati Sambhajinagar)', 'Solapur', 'Kolhapur',
                        'Amravati', 'Nanded', 'Sangli', 'Jalgaon', 'Akola', 'Latur',
                        'Ahmednagar (Ahilyanagar)', 'Chandrapur', 'Parbhani', 'Beed',
                        'Ratnagiri', 'Satara', 'Dhule', 'Buldhana', 'Yavatmal', 'Wardha',
                        'Gondia', 'Bhandara', 'Washim', 'Osmanabad (Dharashiv)', 'Hingoli',
                        'Jalna', 'Panvel', 'Kalyan-Dombivli', 'Mira-Bhayandar',
                        'Vasai-Virar', 'Ulhasnagar', 'Bhiwandi', 'Malegaon', 'Ichalkaranji',
                        'Baramati', 'Karad', 'Sangamner', 'Shirdi', 'Manmad', 'Bhusawal',
                        'Parli', 'Udgir', 'Ambajogai'
                    ],
                    'Manipur' => [
                        'Imphal', 'Thoubal', 'Bishnupur', 'Churachandpur', 'Ukhrul',
                        'Senapati', 'Tamenglong', 'Jiribam', 'Kakching', 'Moreh',
                        'Noney', 'Kangpokpi', 'Tengnoupal', 'Moirang', 'Lilong',
                        'Mayang Imphal', 'Andro', 'Ningthoukhong', 'Wangjing', 'Yairipok'
                    ],
                    'Meghalaya' => [
                        'Shillong', 'Tura', 'Jowai', 'Nongpoh', 'Williamnagar',
                        'Nongstoin', 'Baghmara', 'Khliehriat', 'Mairang', 'Resubelpara',
                        'Cherrapunji (Sohra)', 'Dawki', 'Mawlai', 'Nongthymmai',
                        'Laitumkhrah', 'Umsning', 'Mawkyrwat', 'Ampati', 'Mendipathar', 'Ranikor'
                    ],
                    'Mizoram' => [
                        'Aizawl', 'Lunglei', 'Champhai', 'Kolasib', 'Serchhip',
                        'Mamit', 'Lawngtlai', 'Saiha', 'Hnahthial', 'Saitual',
                        'Khawzawl', 'Bairabi', 'Vairengte', 'Tlabung', 'Thenzawl',
                        'Sialsuk', 'Darlawn', 'Zawlnuam', 'North Vanlaiphai', 'Kawnpui'
                    ],
                    'Nagaland' => [
                        'Kohima', 'Dimapur', 'Mokokchung', 'Tuensang', 'Wokha',
                        'Mon', 'Zunheboto', 'Phek', 'Kiphire', 'Longleng',
                        'Chümoukedima', 'Niuland', 'Tseminyu', 'Noklak', 'Shamator',
                        'Aghunato', 'Pfutsero', 'Jalukie', 'Tuli', 'Changtongya'
                    ],
                    'Odisha' => [
                        'Bhubaneswar', 'Cuttack', 'Rourkela', 'Berhampur (Brahmapur)',
                        'Sambalpur', 'Puri', 'Balasore (Baleswar)', 'Baripada',
                        'Bhadrak', 'Jharsuguda', 'Bargarh', 'Balangir', 'Koraput',
                        'Rayagada', 'Jeypore', 'Angul', 'Dhenkanal', 'Keonjhar',
                        'Sundargarh', 'Jagatsinghpur', 'Kendrapara', 'Jajpur',
                        'Nayagarh', 'Khordha', 'Ganjam', 'Gajapati', 'Kandhamal',
                        'Kalahandi', 'Nuapada', 'Subarnapur (Sonepur)', 'Malkangiri',
                        'Nabarangpur', 'Deogarh', 'Boudh', 'Athagarh', 'Talcher',
                        'Paradeep', 'Barbil', 'Joda', 'Rajgangpur'
                    ],
                    'Punjab' => [
                        'Amritsar', 'Ludhiana', 'Jalandhar', 'Patiala', 'Bathinda',
                        'Mohali (SAS Nagar)', 'Pathankot', 'Hoshiarpur', 'Moga',
                        'Batala', 'Abohar', 'Malerkotla', 'Khanna', 'Phagwara',
                        'Muktsar (Sri Muktsar Sahib)', 'Firozpur', 'Kapurthala',
                        'Barnala', 'Faridkot', 'Sangrur', 'Rupnagar (Ropar)',
                        'Nawanshahr (Shaheed Bhagat Singh Nagar)', 'Fazilka',
                        'Gurdaspur', 'Tarn Taran', 'Rajpura', 'Zirakpur',
                        'Dera Bassi', 'Samrala', 'Sunam', 'Dhuri', 'Nabha',
                        'Samana', 'Patti', 'Nakodar', 'Phillaur', 'Dasuya',
                        'Garhshankar', 'Anandpur Sahib', 'Morinda'
                    ],
                    'Rajasthan' => [
                        'Jaipur', 'Jodhpur', 'Udaipur', 'Kota', 'Ajmer', 'Bikaner',
                        'Alwar', 'Bharatpur', 'Sikar', 'Sri Ganganagar', 'Bhilwara',
                        'Pali', 'Tonk', 'Chittorgarh', 'Barmer', 'Jaisalmer', 'Nagaur',
                        'Jhunjhunu', 'Hanumangarh', 'Dausa', 'Bundi', 'Sawai Madhopur',
                        'Banswara', 'Dungarpur', 'Baran', 'Jhalawar', 'Karauli',
                        'Dhaulpur', 'Rajsamand', 'Sirohi', 'Pratapgarh', 'Beawar',
                        'Kishangarh', 'Makrana', 'Sujangarh', 'Churu', 'Nawalgarh',
                        'Neem Ka Thana', 'Abu Road', 'Mount Abu', 'Balotra', 'Phalodi',
                        'Sojat', 'Falna', 'Didwana', 'Ladnun', 'Merta City',
                        'Kuchaman City', 'Gangapur City', 'Shahpura'
                    ],
                    'Sikkim' => [
                        'Gangtok', 'Namchi', 'Gyalshing (Geyzing)', 'Mangan', 'Singtam',
                        'Rangpo', 'Jorethang', 'Ravangla', 'Nayabazar', 'Soreng',
                        'Pakyong', 'Chungthang', 'Lachung', 'Lachen', 'Pelling',
                        'Rhenock', 'Namthang', 'Melli', 'Dikchu'
                    ],
                    'Tamil Nadu' => [
                        'Chennai', 'Coimbatore', 'Madurai', 'Tiruchirappalli (Trichy)',
                        'Salem', 'Tiruppur', 'Erode', 'Vellore', 'Thoothukudi (Tuticorin)',
                        'Tirunelveli', 'Dindigul', 'Thanjavur', 'Hosur', 'Nagercoil',
                        'Kanchipuram', 'Karur', 'Cuddalore', 'Sivakasi', 'Namakkal',
                        'Pudukkottai', 'Nagapattinam', 'Ramanathapuram', 'Dharmapuri',
                        'Krishnagiri', 'Villupuram', 'Kallakurichi', 'Ariyalur',
                        'Perambalur', 'Virudhunagar', 'Tenkasi', 'Mayiladuthurai',
                        'Tiruvannamalai', 'Ranipet', 'Tirupattur', 'Chengalpattu',
                        'Pollachi', 'Ooty (Udhagamandalam)', 'Coonoor', 'Kumbakonam',
                        'Karaikudi', 'Rajapalayam', 'Ambur', 'Vaniyambadi', 'Arakkonam',
                        'Tambaram', 'Avadi', 'Mettupalayam', 'Gobichettipalayam',
                        'Sathyamangalam'
                    ],
                    'Telangana' => [
                        'Hyderabad', 'Warangal', 'Nizamabad', 'Karimnagar', 'Khammam',
                        'Ramagundam', 'Mahbubnagar', 'Nalgonda', 'Adilabad', 'Suryapet',
                        'Siddipet', 'Miryalaguda', 'Jagtial', 'Mancherial', 'Nirmal',
                        'Kamareddy', 'Bhongir (Yadadri Bhuvanagiri)', 'Vikarabad',
                        'Sangareddy', 'Medak', 'Mahabubabad', 'Wanaparthy', 'Nagarkurnool',
                        'Gadwal (Jogulamba Gadwal)', 'Bhadrachalam', 'Kothagudem',
                        'Bodhan', 'Korutla', 'Metpally', 'Huzurabad', 'Husnabad',
                        'Jangaon', 'Palwancha', 'Tandur', 'Zaheerabad', 'Narayanpet',
                        'Kalwakurthy', 'Devarakonda', 'Kodad', 'Alampur'
                    ],
                    'Tripura' => [
                        'Agartala', 'Udaipur', 'Dharmanagar', 'Kailasahar', 'Ambassa',
                        'Belonia', 'Khowai', 'Teliamura', 'Sabroom', 'Kumarghat',
                        'Sonamura', 'Bishalgarh', 'Amarpur', 'Melaghar', 'Jirania',
                        'Kamalpur', 'Panisagar', 'Santirbazar', 'Manu', 'Kanchanpur'
                    ],
                    'Uttar Pradesh' => [
                        'Lucknow', 'Kanpur', 'Agra', 'Varanasi', 'Prayagraj', 'Ghaziabad',
                        'Noida', 'Meerut', 'Bareilly', 'Moradabad', 'Aligarh', 'Gorakhpur',
                        'Mathura', 'Firozabad', 'Ayodhya', 'Jhansi', 'Muzaffarnagar',
                        'Saharanpur', 'Rampur', 'Shahjahanpur', 'Hapur', 'Bulandshahr',
                        'Baghpat', 'Shamli', 'Bijnor', 'Amroha', 'Sambhal', 'Budaun',
                        'Pilibhit', 'Lakhimpur Kheri', 'Sitapur', 'Hardoi', 'Unnao',
                        'Rae Bareli', 'Sultanpur', 'Amethi', 'Barabanki', 'Bahraich',
                        'Shravasti', 'Gonda', 'Balrampur', 'Basti', 'Siddharthnagar',
                        'Maharajganj', 'Deoria', 'Kushinagar', 'Azamgarh', 'Mau',
                        'Ballia', 'Jaunpur', 'Ghazipur', 'Chandauli', 'Mirzapur',
                        'Sonbhadra', 'Bhadohi', 'Pratapgarh', 'Fatehpur', 'Kaushambi',
                        'Chitrakoot', 'Banda', 'Hamirpur', 'Mahoba', 'Lalitpur', 'Jalaun',
                        'Etawah', 'Auraiya', 'Kannauj', 'Farrukhabad', 'Mainpuri', 'Etah',
                        'Kasganj', 'Hathras', 'Shikohabad', 'Vrindavan', 'Vindhyachal',
                        'Robertsganj', 'Akbarpur (Ambedkar Nagar)', 'Tanda', 'Orai',
                        'Konch', 'Kalpi'
                    ],
                    'Uttarakhand' => [
                        'Dehradun', 'Haridwar', 'Haldwani', 'Nainital', 'Rishikesh',
                        'Roorkee', 'Kashipur', 'Rudrapur', 'Almora', 'Pithoragarh',
                        'Srinagar', 'Kotdwar', 'Ramnagar', 'Khatima', 'Lalkuan',
                        'Ranikhet', 'Bageshwar', 'Champawat', 'Tehri', 'Uttarkashi',
                        'Pauri', 'Gopeshwar', 'Joshimath', 'Rudraprayag', 'Karnaprayag',
                        'Gauchar', 'Tanakpur', 'Dwarahat', 'Lansdowne', 'Mussoorie',
                        'Vikasnagar', 'Herbertpur', 'Doiwala', 'Laksar', 'Manglaur',
                        'Jaspur', 'Bazpur', 'Sitarganj', 'Bhowali', 'Bhimtal'
                    ],
                    'West Bengal' => [
                        'Kolkata', 'Howrah', 'Asansol', 'Siliguri', 'Durgapur',
                        'Bardhaman (Burdwan)', 'Malda', 'Kharagpur', 'Haldia',
                        'Berhampore', 'Krishnanagar', 'Darjeeling', 'Jalpaiguri',
                        'Raiganj', 'Cooch Behar', 'Alipurduar', 'Balurghat', 'Bankura',
                        'Purulia', 'Suri', 'Bolpur', 'Chandannagar', 'Serampore',
                        'Kalyani', 'Barrackpore', 'Barasat', 'Habra', 'Bongaon',
                        'Basirhat', 'Diamond Harbour', 'Baruipur', 'Sonarpur',
                        'Rajpur', 'Tamluk', 'Contai', 'Jhargram', 'Midnapore',
                        'Ghatal', 'Bishnupur', 'Katwa', 'Kalna', 'Nabadwip',
                        'Ranaghat', 'Islampur', 'Dhupguri', 'Falakata',
                        'Gangarampur', 'Canning'
                    ],
                    'Delhi' => ['New Delhi', 'North Delhi', 'South Delhi', 'East Delhi', 'West Delhi', 'Central Delhi', 'Dwarka', 'Rohini'],
                    'Chandigarh' => ['Chandigarh'],
                    'Jammu and Kashmir' => [
                        'Srinagar', 'Jammu', 'Anantnag', 'Baramulla', 'Kathua',
                        'Udhampur', 'Kupwara', 'Pulwama', 'Budgam', 'Bandipora',
                        'Ganderbal', 'Shopian', 'Kulgam', 'Rajouri', 'Poonch',
                        'Doda', 'Kishtwar', 'Ramban', 'Reasi', 'Samba'
                    ],
                    'Ladakh' => [
                        'Leh', 'Kargil', 'Diskit', 'Nubra', 'Khalsi', 'Drass',
                        'Padum', 'Sankoo', 'Turtuk', 'Tangtse', 'Nyoma', 'Hanle',
                        'Durbuk', 'Panamik', 'Hunder', 'Mulbekh', 'Shargole',
                        'Zanskar', 'Chushul', 'Thiksey'
                    ],
                    'Puducherry' => [
                        'Puducherry (Pondicherry)', 'Karaikal', 'Mahe', 'Yanam'
                    ],
                ]
            ],
            [
                'name' => 'United States',
                'code' => 'US',
                'phone_code' => '+1',
                'sort_order' => 2,
                'states' => [
                    'California' => ['Los Angeles', 'San Francisco', 'San Diego', 'San Jose', 'Sacramento', 'Fresno'],
                    'New York' => ['New York City', 'Buffalo', 'Rochester', 'Albany', 'Syracuse'],
                    'Texas' => ['Houston', 'Dallas', 'Austin', 'San Antonio', 'Fort Worth', 'El Paso'],
                    'Florida' => ['Miami', 'Orlando', 'Tampa', 'Jacksonville', 'Fort Lauderdale'],
                    'Illinois' => ['Chicago', 'Aurora', 'Naperville', 'Joliet', 'Springfield'],
                    'Washington' => ['Seattle', 'Spokane', 'Tacoma', 'Bellevue', 'Olympia'],
                    'Massachusetts' => ['Boston', 'Worcester', 'Cambridge', 'Springfield'],
                    'New Jersey' => ['Newark', 'Jersey City', 'Paterson', 'Edison', 'Princeton'],
                    'Georgia' => ['Atlanta', 'Augusta', 'Columbus', 'Savannah'],
                    'Virginia' => ['Virginia Beach', 'Norfolk', 'Chesapeake', 'Richmond'],
                ]
            ],
            [
                'name' => 'United Kingdom',
                'code' => 'GB',
                'phone_code' => '+44',
                'sort_order' => 3,
                'states' => [
                    'England' => ['London', 'Birmingham', 'Manchester', 'Leeds', 'Liverpool', 'Sheffield', 'Bristol', 'Newcastle', 'Leicester', 'Nottingham'],
                    'Scotland' => ['Edinburgh', 'Glasgow', 'Aberdeen', 'Dundee', 'Inverness'],
                    'Wales' => ['Cardiff', 'Swansea', 'Newport', 'Wrexham'],
                    'Northern Ireland' => ['Belfast', 'Derry', 'Lisburn', 'Newry'],
                ]
            ],
            [
                'name' => 'Canada',
                'code' => 'CA',
                'phone_code' => '+1',
                'sort_order' => 4,
                'states' => [
                    'Ontario' => ['Toronto', 'Ottawa', 'Mississauga', 'Brampton', 'Hamilton', 'London', 'Markham'],
                    'British Columbia' => ['Vancouver', 'Surrey', 'Burnaby', 'Richmond', 'Victoria', 'Kelowna'],
                    'Quebec' => ['Montreal', 'Quebec City', 'Laval', 'Gatineau'],
                    'Alberta' => ['Calgary', 'Edmonton', 'Red Deer', 'Lethbridge'],
                    'Manitoba' => ['Winnipeg', 'Brandon'],
                ]
            ],
            [
                'name' => 'Australia',
                'code' => 'AU',
                'phone_code' => '+61',
                'sort_order' => 5,
                'states' => [
                    'New South Wales' => ['Sydney', 'Newcastle', 'Wollongong', 'Central Coast'],
                    'Victoria' => ['Melbourne', 'Geelong', 'Ballarat', 'Bendigo'],
                    'Queensland' => ['Brisbane', 'Gold Coast', 'Sunshine Coast', 'Townsville', 'Cairns'],
                    'Western Australia' => ['Perth', 'Mandurah', 'Bunbury'],
                    'South Australia' => ['Adelaide'],
                    'Tasmania' => ['Hobart', 'Launceston'],
                    'Australian Capital Territory' => ['Canberra'],
                ]
            ],
            [
                'name' => 'United Arab Emirates',
                'code' => 'AE',
                'phone_code' => '+971',
                'sort_order' => 6,
                'states' => [
                    'Dubai' => ['Dubai City', 'Deira', 'Bur Dubai', 'Jumeirah', 'Downtown Dubai'],
                    'Abu Dhabi' => ['Abu Dhabi City', 'Al Ain', 'Ruwais'],
                    'Sharjah' => ['Sharjah City', 'Khor Fakkan', 'Kalba'],
                    'Ajman' => ['Ajman City'],
                    'Ras Al Khaimah' => ['Ras Al Khaimah City'],
                    'Fujairah' => ['Fujairah City'],
                    'Umm Al Quwain' => ['Umm Al Quwain City'],
                ]
            ],
            [
                'name' => 'Saudi Arabia',
                'code' => 'SA',
                'phone_code' => '+966',
                'sort_order' => 7,
                'states' => [
                    'Riyadh Region' => ['Riyadh', 'Al Kharj', 'Al Majma\'ah'],
                    'Makkah Region' => ['Jeddah', 'Mecca', 'Taif'],
                    'Eastern Province' => ['Dammam', 'Khobar', 'Jubail', 'Dhahran', 'Hofuf'],
                    'Madinah Region' => ['Medina', 'Yanbu'],
                ]
            ],
            [
                'name' => 'Qatar',
                'code' => 'QA',
                'phone_code' => '+974',
                'sort_order' => 8,
                'states' => [
                    'Doha' => ['Doha', 'West Bay', 'The Pearl'],
                    'Al Rayyan' => ['Al Rayyan', 'Education City'],
                    'Al Wakrah' => ['Al Wakrah', 'Mesaieed'],
                    'Al Khor' => ['Al Khor'],
                ]
            ],
            [
                'name' => 'Kuwait',
                'code' => 'KW',
                'phone_code' => '+965',
                'sort_order' => 9,
                'states' => [
                    'Capital' => ['Kuwait City', 'Sharq'],
                    'Hawalli' => ['Hawalli', 'Salmiya'],
                    'Farwaniya' => ['Farwaniya', 'Khaitan'],
                    'Ahmadi' => ['Ahmadi', 'Fahaheel'],
                ]
            ],
            [
                'name' => 'Oman',
                'code' => 'OM',
                'phone_code' => '+968',
                'sort_order' => 10,
                'states' => [
                    'Muscat' => ['Muscat', 'Ruwi', 'Seeb', 'Muttrah'],
                    'Dhofar' => ['Salalah'],
                    'Al Batinah' => ['Sohar'],
                ]
            ],
            [
                'name' => 'Bahrain',
                'code' => 'BH',
                'phone_code' => '+973',
                'sort_order' => 11,
                'states' => [
                    'Capital' => ['Manama'],
                    'Muharraq' => ['Muharraq'],
                    'Northern' => ['Hamad Town'],
                    'Southern' => ['Riffa'],
                ]
            ],
            [
                'name' => 'Singapore',
                'code' => 'SG',
                'phone_code' => '+65',
                'sort_order' => 12,
                'states' => [
                    'Central Region' => ['Singapore', 'Orchard', 'Marina Bay', 'Tanglin', 'Bishan'],
                    'East Region' => ['Tampines', 'Bedok', 'Changi'],
                    'West Region' => ['Jurong East', 'Clementi'],
                    'North Region' => ['Woodlands', 'Yishun'],
                ]
            ],
            [
                'name' => 'New Zealand',
                'code' => 'NZ',
                'phone_code' => '+64',
                'sort_order' => 13,
                'states' => [
                    'Auckland' => ['Auckland'],
                    'Wellington' => ['Wellington'],
                    'Canterbury' => ['Christchurch'],
                    'Waikato' => ['Hamilton'],
                    'Otago' => ['Dunedin', 'Queenstown'],
                ]
            ],
            [
                'name' => 'Germany',
                'code' => 'DE',
                'phone_code' => '+49',
                'sort_order' => 14,
                'states' => [
                    'Bavaria' => ['Munich', 'Nuremberg', 'Augsburg'],
                    'Berlin' => ['Berlin'],
                    'North Rhine-Westphalia' => ['Cologne', 'Düsseldorf', 'Dortmund', 'Essen', 'Bonn'],
                    'Hesse' => ['Frankfurt', 'Wiesbaden', 'Kassel'],
                    'Baden-Württemberg' => ['Stuttgart', 'Karlsruhe', 'Mannheim', 'Heidelberg'],
                    'Hamburg' => ['Hamburg'],
                ]
            ],
            [
                'name' => 'France',
                'code' => 'FR',
                'phone_code' => '+33',
                'sort_order' => 15,
                'states' => [
                    'Île-de-France' => ['Paris', 'Boulogne-Billancourt', 'Versailles'],
                    'Provence-Alpes-Côte d\'Azur' => ['Marseille', 'Nice', 'Cannes', 'Aix-en-Provence'],
                    'Auvergne-Rhône-Alpes' => ['Lyon', 'Grenoble'],
                    'Occitanie' => ['Toulouse', 'Montpellier'],
                ]
            ],
            [
                'name' => 'Italy',
                'code' => 'IT',
                'phone_code' => '+39',
                'sort_order' => 16,
                'states' => [
                    'Lombardy' => ['Milan', 'Brescia', 'Monza'],
                    'Lazio' => ['Rome'],
                    'Veneto' => ['Venice', 'Verona', 'Padua'],
                    'Piedmont' => ['Turin'],
                ]
            ],
            [
                'name' => 'Netherlands',
                'code' => 'NL',
                'phone_code' => '+31',
                'sort_order' => 17,
                'states' => [
                    'North Holland' => ['Amsterdam', 'Haarlem'],
                    'South Holland' => ['Rotterdam', 'The Hague', 'Leiden'],
                    'Utrecht' => ['Utrecht'],
                    'North Brabant' => ['Eindhoven', 'Tilburg'],
                ]
            ],
            [
                'name' => 'South Africa',
                'code' => 'ZA',
                'phone_code' => '+27',
                'sort_order' => 18,
                'states' => [
                    'Gauteng' => ['Johannesburg', 'Pretoria'],
                    'Western Cape' => ['Cape Town', 'Stellenbosch'],
                    'KwaZulu-Natal' => ['Durban'],
                ]
            ],
            [
                'name' => 'Malaysia',
                'code' => 'MY',
                'phone_code' => '+60',
                'sort_order' => 19,
                'states' => [
                    'Kuala Lumpur' => ['Kuala Lumpur'],
                    'Selangor' => ['Petaling Jaya', 'Shah Alam', 'Subang Jaya'],
                    'Penang' => ['George Town', 'Butterworth'],
                    'Johor' => ['Johor Bahru'],
                ]
            ],
            [
                'name' => 'Ireland',
                'code' => 'IE',
                'phone_code' => '+353',
                'sort_order' => 20,
                'states' => [
                    'Leinster' => ['Dublin', 'Dundalk'],
                    'Munster' => ['Cork', 'Limerick'],
                    'Connacht' => ['Galway'],
                ]
            ],
        ];

        foreach ($countriesData as $cData) {
            $statesData = $cData['states'] ?? [];
            unset($cData['states']);

            $country = Country::firstOrNew(['name' => $cData['name']]);
            $country->fill([
                'code' => $cData['code'],
                'phone_code' => $cData['phone_code'],
                'sort_order' => $cData['sort_order'],
                'is_active' => true,
            ]);
            $country->save();

            $stateSortOrder = 1;
            foreach ($statesData as $stateName => $citiesList) {
                $state = State::firstOrCreate(
                    [
                        'country_id' => $country->id,
                        'name' => $stateName,
                    ],
                    [
                        'sort_order' => $stateSortOrder++,
                        'is_active' => true,
                    ]
                );

                $citySortOrder = 1;
                foreach ($citiesList as $cityName) {
                    City::firstOrCreate(
                        [
                            'state_id' => $state->id,
                            'name' => $cityName,
                        ],
                        [
                            'sort_order' => $citySortOrder++,
                            'is_active' => true,
                        ]
                    );
                }
            }
        }
    }
}
