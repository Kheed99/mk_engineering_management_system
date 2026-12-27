-- MIGRATION v6: service photos and the final list of 7 services.

USE mk_engineering_db;

ALTER TABLE Services ADD COLUMN IF NOT EXISTS image VARCHAR(150) NULL;

INSERT INTO Services (name, description, rate)
SELECT 'Automatic Gate Installation', 'Supply and installation of automatic gate motors', 1500.00 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Services WHERE name = 'Automatic Gate Installation');
INSERT INTO Services (name, description, rate)
SELECT 'CCTV Installation', 'Camera, recorder and cabling installation', 1200.00 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Services WHERE name = 'CCTV Installation');
INSERT INTO Services (name, description, rate)
SELECT 'Residential & Commercial Wiring', 'Complete wiring for homes, shops and offices', 800.00 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Services WHERE name = 'Residential & Commercial Wiring');
INSERT INTO Services (name, description, rate)
SELECT 'Solar Installation', 'Solar panel, inverter and battery installation', 2500.00 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Services WHERE name = 'Solar Installation');

DELETE FROM Services
WHERE name NOT IN ('Panel Wiring Installation', 'Fault Diagnosis', 'Cable Termination', 'Automatic Gate Installation',
                   'CCTV Installation', 'Residential & Commercial Wiring', 'Solar Installation')
  AND NOT EXISTS (SELECT 1 FROM OrderServices  os WHERE os.service_id = Services.service_id)
  AND NOT EXISTS (SELECT 1 FROM InquiryItems   ii WHERE ii.service_id = Services.service_id)
  AND NOT EXISTS (SELECT 1 FROM QuotationItems qi WHERE qi.service_id = Services.service_id);

UPDATE Services SET image = 'panel wiring installation'       WHERE name = 'Panel Wiring Installation';
UPDATE Services SET image = 'fault diagnosis'                 WHERE name = 'Fault Diagnosis';
UPDATE Services SET image = 'cable termination'               WHERE name = 'Cable Termination';
UPDATE Services SET image = 'automatic gate installation'     WHERE name = 'Automatic Gate Installation';
UPDATE Services SET image = 'cctv installation'               WHERE name = 'CCTV Installation';
UPDATE Services SET image = 'residential & commercial wiring' WHERE name = 'Residential & Commercial Wiring';
UPDATE Services SET image = 'solar installation'              WHERE name = 'Solar Installation';

SELECT service_id, name, image FROM Services ORDER BY name;
