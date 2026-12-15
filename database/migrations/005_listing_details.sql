-- Apply once after migration 004. Existing garments remain unassessed.
ALTER TABLE inventory
  ADD COLUMN condition_grade varchar(12) DEFAULT NULL,
  ADD COLUMN wear_notes varchar(500) DEFAULT NULL,
  ADD COLUMN chest_width decimal(4,1) DEFAULT NULL,
  ADD COLUMN back_length decimal(4,1) DEFAULT NULL,
  ADD COLUMN sleeve_length decimal(4,1) DEFAULT NULL,
  ADD COLUMN waist_width decimal(4,1) DEFAULT NULL,
  ADD COLUMN rise decimal(4,1) DEFAULT NULL,
  ADD COLUMN inseam decimal(4,1) DEFAULT NULL;
