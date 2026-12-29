-- MIGRATION v7: services priced per unit.
--   Solar Installation:              K1,200 per kW of inverter size
--   Residential & Commercial Wiring: K20 per m² of building area

USE mk_engineering_db;

ALTER TABLE Services ADD COLUMN IF NOT EXISTS unit VARCHAR(10) NULL;

UPDATE Services SET rate = 1200.00, unit = 'kW', description = 'Priced by the inverter size'
WHERE name = 'Solar Installation';
UPDATE Services SET rate = 20.00, unit = 'm²', description = 'Priced by the floor area of the building'
WHERE name = 'Residential & Commercial Wiring';

ALTER TABLE InquiryItems DROP CONSTRAINT IF EXISTS chk_inqitems_qty;
ALTER TABLE InquiryItems MODIFY quantity DECIMAL(10,2) NOT NULL DEFAULT 1;
ALTER TABLE InquiryItems ADD CONSTRAINT chk_inqitems_qty CHECK (quantity > 0);

ALTER TABLE QuotationItems DROP CONSTRAINT IF EXISTS chk_quoteitems_qty;
ALTER TABLE QuotationItems MODIFY quantity DECIMAL(10,2) NOT NULL DEFAULT 1;
ALTER TABLE QuotationItems ADD CONSTRAINT chk_quoteitems_qty CHECK (quantity > 0);

ALTER TABLE OrderServices MODIFY quantity DECIMAL(10,2) NOT NULL DEFAULT 1;

-- Check: Solar and Wiring should show their unit and rate
SELECT service_id, name, rate, unit FROM Services ORDER BY name;
