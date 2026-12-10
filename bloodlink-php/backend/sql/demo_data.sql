-- BloodLink synthetic demo records.
-- Safe to import more than once: accounts/profiles/institutions use unique keys,
-- and patients, requests, messages and notifications check for existing rows.
-- Demo account password for all accounts below: password123

INSERT IGNORE INTO account (account_type, email, password_hash) VALUES
('Personal Account', 'rafi.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'samia.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'nayeem.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'anika.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'tahmid.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'jannat.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'shuvo.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'nusrat.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'fahim.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'tasnim.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'alif.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Personal Account', 'sadia.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Institutional Account', 'savarhospital.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722'),
('Institutional Account', 'cumillamed.demo@example.com', '$2y$12$dhL/LV3eZsy2dyaPoqFY0.Sf4tblco42zNPM57egIydzqmJeKB722');

INSERT IGNORE INTO personal_user
(name, phone_number, email, country, district, police_station, blood_group, gender, date_of_birth,
 available_for_donation, current_school_college_university, last_blood_donation_date, account_id)
SELECT s.name, s.phone_number, s.email, 'Bangladesh', s.district, s.police_station, s.blood_group,
       s.gender, s.date_of_birth, 1, s.school, NULL, a.account_id
FROM (
    SELECT 'Rafi Ahmed' AS name, '01800000011' AS phone_number, 'rafi.demo@example.com' AS email,
           'Dhaka' AS district, 'Savar Model' AS police_station, 'O+' AS blood_group, 'Male' AS gender,
           '1998-05-02' AS date_of_birth, 'University of Dhaka' AS school
    UNION ALL SELECT 'Samia Akter', '01800000012', 'samia.demo@example.com', 'Chattogram', 'Mirsharai', 'A-', 'Female', '1999-11-15', 'Chittagong University'
    UNION ALL SELECT 'Nayeem Hasan', '01800000013', 'nayeem.demo@example.com', 'Khulna', 'Rupsha', 'B+', 'Male', '2001-03-09', 'Khulna University'
    UNION ALL SELECT 'Anika Rahman', '01800000014', 'anika.demo@example.com', 'Rajshahi', 'Paba', 'AB+', 'Female', '1999-07-21', 'Rajshahi University'
    UNION ALL SELECT 'Tahmid Islam', '01800000015', 'tahmid.demo@example.com', 'Sylhet', 'Zakiganj', 'O-', 'Male', '1998-12-01', 'Shahjalal University'
    UNION ALL SELECT 'Jannat Sultana', '01800000016', 'jannat.demo@example.com', 'Cumilla', 'Kotwali Model', 'A+', 'Female', '2000-02-25', 'Cumilla University'
    UNION ALL SELECT 'Shuvo Das', '01800000017', 'shuvo.demo@example.com', 'Rangpur', 'Kotwali', 'B-', 'Male', '1996-09-10', 'Begum Rokeya University'
    UNION ALL SELECT 'Nusrat Jahan', '01800000018', 'nusrat.demo@example.com', 'Barishal', 'Bakerganj', 'AB-', 'Female', '2002-04-13', 'University of Barishal'
    UNION ALL SELECT 'Fahim Chowdhury', '01800000019', 'fahim.demo@example.com', 'Mymensingh', 'Kotwali', 'O+', 'Male', '1994-08-06', 'Bangladesh Agricultural University'
    UNION ALL SELECT 'Tasnim Akter', '01800000020', 'tasnim.demo@example.com', 'Narayanganj', 'Siddhirganj', 'A+', 'Female', '2003-06-18', 'National University'
    UNION ALL SELECT 'Alif Hossain', '01800000021', 'alif.demo@example.com', 'Dhaka', 'Savar Model', 'O-', 'Male', '1997-04-11', 'Jahangirnagar University'
    UNION ALL SELECT 'Sadia Islam', '01800000022', 'sadia.demo@example.com', 'Chattogram', 'Mirsharai', 'B+', 'Female', '2000-10-07', 'Chittagong Medical University'
) AS s
JOIN account a ON a.email = s.email;

INSERT IGNORE INTO institution
(institution_name, hospital_registration_number, official_email, contact_number, country, district,
 police_station, map_location, account_id)
SELECT s.institution_name, s.registration_number, s.email, s.phone, 'Bangladesh', s.district,
       s.police_station, s.map_location, a.account_id
FROM (
    SELECT 'Savar General Hospital Demo' AS institution_name, 'HOSP-DHK-DEMO-003' AS registration_number,
           'savarhospital.demo@example.com' AS email, '01910000003' AS phone,
           'Dhaka' AS district, 'Savar Model' AS police_station, 'Savar, Dhaka' AS map_location
    UNION ALL SELECT 'Cumilla Medical College Hospital Demo', 'HOSP-COM-DEMO-004',
           'cumillamed.demo@example.com', '01910000004', 'Cumilla', 'Kotwali Model', 'Cumilla'
) AS s
JOIN account a ON a.email = s.email;

INSERT INTO patient
(patient_name, blood_group, country, district, hospital_location, hospital_map_lat, hospital_map_lng,
 police_station, required_bags, description, required_date, status, added_by_user_id, institution_id)
SELECT s.patient_name, s.blood_group, 'Bangladesh', s.district, i.institution_name, NULL, NULL,
       s.police_station, s.required_bags, 'Synthetic BloodLink demo patient record.',
       DATE_ADD(CURRENT_TIMESTAMP, INTERVAL s.days_until_required DAY), 'Open', u.user_id, i.institution_id
FROM (
    SELECT 'Demo Patient - Asha Rahman' AS patient_name, 'O+' AS blood_group, 'Dhaka' AS district,
           'Savar Model' AS police_station, 2 AS required_bags, 7 AS days_until_required,
           'rafi.demo@example.com' AS owner_email, 'savarhospital.demo@example.com' AS institution_email
    UNION ALL SELECT 'Demo Patient - Mitu Akter', 'A-', 'Chattogram', 'Mirsharai', 1, 8, 'samia.demo@example.com', 'cumillamed.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Rashed Hasan', 'B+', 'Khulna', 'Rupsha', 2, 9, 'nayeem.demo@example.com', 'savarhospital.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Tania Sultana', 'AB+', 'Rajshahi', 'Paba', 1, 10, 'anika.demo@example.com', 'cumillamed.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Imran Hossain', 'O-', 'Sylhet', 'Zakiganj', 3, 11, 'tahmid.demo@example.com', 'savarhospital.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Nabila Islam', 'A+', 'Cumilla', 'Kotwali Model', 1, 12, 'jannat.demo@example.com', 'cumillamed.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Sohan Das', 'B-', 'Rangpur', 'Kotwali', 2, 13, 'shuvo.demo@example.com', 'savarhospital.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Rupa Jahan', 'AB-', 'Barishal', 'Bakerganj', 1, 14, 'nusrat.demo@example.com', 'cumillamed.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Fahad Chowdhury', 'O+', 'Mymensingh', 'Kotwali', 2, 15, 'fahim.demo@example.com', 'savarhospital.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Rima Akter', 'A+', 'Narayanganj', 'Siddhirganj', 1, 16, 'tasnim.demo@example.com', 'cumillamed.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Arif Hossain', 'O-', 'Dhaka', 'Savar Model', 2, 17, 'alif.demo@example.com', 'savarhospital.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Sadia Rahman', 'B+', 'Chattogram', 'Mirsharai', 1, 18, 'sadia.demo@example.com', 'cumillamed.demo@example.com'
    UNION ALL SELECT 'Demo Patient - Farhan Ahmed', 'A+', 'Cumilla', 'Kotwali Model', 2, 19, 'jannat.demo@example.com', 'savarhospital.demo@example.com'
) AS s
JOIN personal_user u ON u.email = s.owner_email
JOIN institution i ON i.official_email = s.institution_email
WHERE NOT EXISTS (
    SELECT 1 FROM patient p
    WHERE p.patient_name = s.patient_name AND p.added_by_user_id = u.user_id
);

INSERT INTO blood_request
(patient_id, requester_id, donor_id, institution_id, request_date, required_date, blood_group,
 status, accepted_at, rejected_at)
SELECT p.patient_id, requester.user_id, donor.user_id, p.institution_id, CURRENT_TIMESTAMP,
       p.required_date, p.blood_group, s.request_status,
       IF(s.request_status = 'Accepted', CURRENT_TIMESTAMP, NULL),
       IF(s.request_status = 'Rejected', CURRENT_TIMESTAMP, NULL)
FROM (
    SELECT 'Demo Patient - Asha Rahman' AS patient_name, 'rafi.demo@example.com' AS requester_email,
           'rahim@example.com' AS donor_email, 'Pending' AS request_status
    UNION ALL SELECT 'Demo Patient - Mitu Akter', 'samia.demo@example.com', 'alif.demo@example.com', 'Accepted'
    UNION ALL SELECT 'Demo Patient - Rashed Hasan', 'nayeem.demo@example.com', 'sadia.demo@example.com', 'Pending'
    UNION ALL SELECT 'Demo Patient - Tania Sultana', 'anika.demo@example.com', 'rafi.demo@example.com', 'Accepted'
    UNION ALL SELECT 'Demo Patient - Imran Hossain', 'tahmid.demo@example.com', 'alif.demo@example.com', 'Accepted'
    UNION ALL SELECT 'Demo Patient - Nabila Islam', 'jannat.demo@example.com', 'samia.demo@example.com', 'Pending'
    UNION ALL SELECT 'Demo Patient - Sohan Das', 'shuvo.demo@example.com', 'nayeem.demo@example.com', 'Rejected'
    UNION ALL SELECT 'Demo Patient - Rupa Jahan', 'nusrat.demo@example.com', 'tahmid.demo@example.com', 'Accepted'
    UNION ALL SELECT 'Demo Patient - Fahad Chowdhury', 'fahim.demo@example.com', 'rahim@example.com', 'Pending'
    UNION ALL SELECT 'Demo Patient - Rima Akter', 'tasnim.demo@example.com', 'karim@example.com', 'Accepted'
    UNION ALL SELECT 'Demo Patient - Arif Hossain', 'alif.demo@example.com', 'tahmid.demo@example.com', 'Pending'
    UNION ALL SELECT 'Demo Patient - Sadia Rahman', 'sadia.demo@example.com', 'nabila@example.com', 'Accepted'
    UNION ALL SELECT 'Demo Patient - Farhan Ahmed', 'jannat.demo@example.com', 'karim@example.com', 'Pending'
) AS s
JOIN patient p ON p.patient_name = s.patient_name
JOIN personal_user requester ON requester.email = s.requester_email
JOIN personal_user donor ON donor.email = s.donor_email
WHERE NOT EXISTS (
    SELECT 1 FROM blood_request existing
    WHERE existing.patient_id = p.patient_id
      AND existing.requester_id = requester.user_id
      AND existing.donor_id = donor.user_id
);

INSERT INTO message (request_id, sender_id, receiver_id, message_text, sent_at)
SELECT r.request_id, r.requester_id, r.donor_id,
       CONCAT('Hello, this is a demo message about ', p.patient_name, '.') , CURRENT_TIMESTAMP
FROM blood_request r
JOIN patient p ON p.patient_id = r.patient_id
WHERE r.status = 'Accepted'
  AND p.patient_name IN (
      'Demo Patient - Mitu Akter', 'Demo Patient - Tania Sultana',
      'Demo Patient - Imran Hossain', 'Demo Patient - Rupa Jahan',
      'Demo Patient - Rima Akter', 'Demo Patient - Sadia Rahman'
  )
  AND NOT EXISTS (
      SELECT 1 FROM message m
      WHERE m.request_id = r.request_id
        AND m.sender_id = r.requester_id
        AND m.message_text = CONCAT('Hello, this is a demo message about ', p.patient_name, '.')
  );

INSERT INTO message (request_id, sender_id, receiver_id, message_text, sent_at)
SELECT r.request_id, r.donor_id, r.requester_id,
       'Thank you. I am available to coordinate the donation.', CURRENT_TIMESTAMP
FROM blood_request r
JOIN patient p ON p.patient_id = r.patient_id
WHERE r.status = 'Accepted'
  AND p.patient_name IN (
      'Demo Patient - Mitu Akter', 'Demo Patient - Tania Sultana',
      'Demo Patient - Imran Hossain', 'Demo Patient - Rupa Jahan',
      'Demo Patient - Rima Akter', 'Demo Patient - Sadia Rahman'
  )
  AND NOT EXISTS (
      SELECT 1 FROM message m
      WHERE m.request_id = r.request_id
        AND m.sender_id = r.donor_id
        AND m.message_text = 'Thank you. I am available to coordinate the donation.'
  );

INSERT INTO notification (institution_id, request_id, notification_type, notification_message)
SELECT r.institution_id, r.request_id, 'Demo Blood Request',
       CONCAT('Demo blood request for ', p.patient_name, ' (', r.blood_group, ').')
FROM blood_request r
JOIN patient p ON p.patient_id = r.patient_id
WHERE p.patient_name LIKE 'Demo Patient - %'
  AND NOT EXISTS (
      SELECT 1 FROM notification n
      WHERE n.request_id = r.request_id AND n.notification_type = 'Demo Blood Request'
  );

INSERT INTO user_notification (user_id, request_id, notification_type, notification_message)
SELECT r.requester_id, r.request_id, 'Demo Request Update',
       CONCAT('Demo request status: ', r.status, ' for ', p.patient_name, '.')
FROM blood_request r
JOIN patient p ON p.patient_id = r.patient_id
WHERE p.patient_name LIKE 'Demo Patient - %'
  AND NOT EXISTS (
      SELECT 1 FROM user_notification n
      WHERE n.request_id = r.request_id AND n.notification_type = 'Demo Request Update'
  );
