-- Contacts transcribed from Badhan_Contact_Table_From_Provided_Pictures.pdf.
-- Entries whose only zone was Departmental Zone-01 are intentionally omitted.
-- ? and * are preserved where digits were unreadable; NULL means no number was listed.
-- The member/name/zone check makes this seed safe to apply more than once.

INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Ayubullah Hossain', 'Executive Member', '01717-598814', 'Central Council', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Ayubullah Hossain' AND designation = 'Executive Member' AND unit_zone = 'Central Council');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Yamul Islam Baki', 'Executive Member', NULL, 'Central Council', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Yamul Islam Baki' AND designation = 'Executive Member' AND unit_zone = 'Central Council');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Hasan', 'Executive Member', NULL, 'Central Council', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Hasan' AND designation = 'Executive Member' AND unit_zone = 'Central Council');

INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Shahjahan', 'Convener', '01789-384213', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Shahjahan' AND designation = 'Convener' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Abu Al Mamun', 'Joint Convener', '01408-588846', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Abu Al Mamun' AND designation = 'Joint Convener' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Noman Raj', 'Member', '01819-487735', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Noman Raj' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. L. L. Rahman', 'Member', '01819-377022', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. L. L. Rahman' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Borna Akand', 'Member', '01792-869284', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Borna Akand' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Raj', 'Member', '01758-268230', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Raj' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Shafiqul Islam', 'Member', '01305-389353', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Shafiqul Islam' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Ahmed Muhammad', 'Member', '01745-856279', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Ahmed Muhammad' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Jainul Abedin', 'Member', '01792-869284', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Jainul Abedin' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Rakib Hossain', 'Member', '01823-444103', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Rakib Hossain' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Borhan Uddin', 'Member', '01864-917277', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Borhan Uddin' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Rafan Zaman', 'Member', '01705-397485', 'Chittagong University Family, Departmental Zone-02', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Rafan Zaman' AND designation = 'Member' AND unit_zone = 'Chittagong University Family, Departmental Zone-02');

INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Mujahidul Haque', 'President', '01842-436940', 'Dhaka South Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Mujahidul Haque' AND designation = 'President' AND unit_zone = 'Dhaka South Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Mufattihah Hossain Mayisha', 'Executive Member', '01784-033039', 'Dhaka South Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Mufattihah Hossain Mayisha' AND designation = 'Executive Member' AND unit_zone = 'Dhaka South Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Shaimur Reza Monmoy', 'Executive Member', '01315-824025', 'Dhaka South Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Shaimur Reza Monmoy' AND designation = 'Executive Member' AND unit_zone = 'Dhaka South Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Jeni', 'Secretary', '01760-****35', 'Eden Mohila College Unit, Dhaka South Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Jeni' AND designation = 'Secretary' AND unit_zone = 'Eden Mohila College Unit, Dhaka South Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Sumaiya Jahan Alvi', 'Organizing Secretary', '01760-****35', 'Eden Mohila College Unit, Dhaka South Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Sumaiya Jahan Alvi' AND designation = 'Organizing Secretary' AND unit_zone = 'Eden Mohila College Unit, Dhaka South Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Zerin Bushra', 'Publicity & Publication Secretary', '01617-****50', 'Eden Mohila College Unit, Dhaka South Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Zerin Bushra' AND designation = 'Publicity & Publication Secretary' AND unit_zone = 'Eden Mohila College Unit, Dhaka South Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Tasnim Ferdous', 'Executive Member', '01613-8**50', 'Eden Mohila College Unit, Dhaka South Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Tasnim Ferdous' AND designation = 'Executive Member' AND unit_zone = 'Eden Mohila College Unit, Dhaka South Zone');

INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Mohammad Shahriar Akter Sohag', 'Zonal Representative', '01855-638320', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Mohammad Shahriar Akter Sohag' AND designation = 'Zonal Representative' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Saleh Mohammad Samir', 'President', '01747-760606', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Saleh Mohammad Samir' AND designation = 'President' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Sadia Khatun', 'Vice President', '01924-999942', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Sadia Khatun' AND designation = 'Vice President' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Maisa Mariam', 'Vice President', '0130?-9??790', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Maisa Mariam' AND designation = 'Vice President' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Sifat Hossain', 'General Secretary', '01316-074969', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Sifat Hossain' AND designation = 'General Secretary' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Mostafizur Rahman Siam', 'Joint General Secretary', '01318-900304', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Mostafizur Rahman Siam' AND designation = 'Joint General Secretary' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Hamidul Islam Shanto', 'Organizing Secretary', '01784-737321', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Hamidul Islam Shanto' AND designation = 'Organizing Secretary' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Nur-e-Jannat', 'Joint Organizing Secretary', '01779-?4?20', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Nur-e-Jannat' AND designation = 'Joint Organizing Secretary' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Ishrat Jahan Mim', 'Treasurer', '01789-??963', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Ishrat Jahan Mim' AND designation = 'Treasurer' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Rahat Hossain', 'Office Secretary', '01928-184607', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Rahat Hossain' AND designation = 'Office Secretary' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Redowanul Haque Smaran', 'Publicity & Publication Secretary', '01869-346134', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Redowanul Haque Smaran' AND designation = 'Publicity & Publication Secretary' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Swarna Khatun', 'Information & Education Secretary', '01759-899997', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Swarna Khatun' AND designation = 'Information & Education Secretary' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Rafiul Islam Kafi', 'Executive Member', '01788-587252', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Rafiul Islam Kafi' AND designation = 'Executive Member' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Nashita Islam Badhan', 'Executive Member', '0177?-???725', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Nashita Islam Badhan' AND designation = 'Executive Member' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Rukhsana Parvin Rupa', 'Executive Member', '0170?-???095', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Rukhsana Parvin Rupa' AND designation = 'Executive Member' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Jerin Khatun', 'Executive Member', '01748-999934', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Jerin Khatun' AND designation = 'Executive Member' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Suraiya Sultana Srishti', 'Executive Member', '01819-99?57', 'Rajshahi College Unit, Rajshahi Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Suraiya Sultana Srishti' AND designation = 'Executive Member' AND unit_zone = 'Rajshahi College Unit, Rajshahi Zone');

INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Sifat Al Huzaifa', 'Publicity & Publication Secretary', '01572-901860', 'University of Frontier Technology Bangladesh Unit, Departmental Zone-01', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Sifat Al Huzaifa' AND designation = 'Publicity & Publication Secretary' AND unit_zone = 'University of Frontier Technology Bangladesh Unit, Departmental Zone-01');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Mahfuz Ahmed', 'Information & Education Secretary', '01706-478671', 'University of Frontier Technology Bangladesh Unit, Departmental Zone-01', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Mahfuz Ahmed' AND designation = 'Information & Education Secretary' AND unit_zone = 'University of Frontier Technology Bangladesh Unit, Departmental Zone-01');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Rakib Hasan', 'Executive Member', '01705-185376', 'University of Frontier Technology Bangladesh Unit, Departmental Zone-01', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Rakib Hasan' AND designation = 'Executive Member' AND unit_zone = 'University of Frontier Technology Bangladesh Unit, Departmental Zone-01');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Ar Raisatunnesa Hridika', 'Executive Member', '01919-271193', 'University of Frontier Technology Bangladesh Unit, Departmental Zone-01', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Ar Raisatunnesa Hridika' AND designation = 'Executive Member' AND unit_zone = 'University of Frontier Technology Bangladesh Unit, Departmental Zone-01');

INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Manik Hossain', 'Executive Member', NULL, 'Rangpur Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Manik Hossain' AND designation = 'Executive Member' AND unit_zone = 'Rangpur Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Sania Akter', 'General Secretary', '01388-37???', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Sania Akter' AND designation = 'General Secretary' AND unit_zone = 'Barishal Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Shahriyar Anik', 'Secretary', '012??', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Shahriyar Anik' AND designation = 'Secretary' AND unit_zone = 'Barishal Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Nikhil Hasan', 'Secretary', '019??', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Nikhil Hasan' AND designation = 'Secretary' AND unit_zone = 'Barishal Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Parvezul Islam', 'Publicity & Publication Secretary', '01775-04994', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Parvezul Islam' AND designation = 'Publicity & Publication Secretary' AND unit_zone = 'Barishal Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Shoyab', 'Executive Member', '01856-867636', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Shoyab' AND designation = 'Executive Member' AND unit_zone = 'Barishal Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Sharif Islam', 'Executive Member', '01818-350791', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Sharif Islam' AND designation = 'Executive Member' AND unit_zone = 'Barishal Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Md. Naisul Haque', 'Executive Member', '01368-853201', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Md. Naisul Haque' AND designation = 'Executive Member' AND unit_zone = 'Barishal Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Baha Al Siram', 'Executive Member', '01658-77879', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Baha Al Siram' AND designation = 'Executive Member' AND unit_zone = 'Barishal Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Tuhin Bari', 'Executive Member', '01916-25204', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Tuhin Bari' AND designation = 'Executive Member' AND unit_zone = 'Barishal Zone');
INSERT INTO badhon_member (member_name, designation, phone_number, unit_zone, active_status)
SELECT 'Tili Hawladar', 'Executive Member', '01939-73633', 'Barishal Zone', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM badhon_member WHERE member_name = 'Tili Hawladar' AND designation = 'Executive Member' AND unit_zone = 'Barishal Zone');
