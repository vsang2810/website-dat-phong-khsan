-- Migration 005: Add allow_prebooking setting on room_types for sold-out prebooking control
ALTER TABLE room_types
ADD COLUMN allow_prebooking TINYINT(1) NOT NULL DEFAULT 1 AFTER status;
