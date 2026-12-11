-- Add attachment column to reports table
ALTER TABLE reports
ADD COLUMN attachment VARCHAR(255) NULL AFTER message;
