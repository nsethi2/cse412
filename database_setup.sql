-- =============================================================
-- CSE 412 – Group 19 – Phase 03
-- Library Study Room Reservation System
-- database_setup.sql
--
-- This shouls be run once to create the data, either in pgadmin or in terminal
--
-- Usage:
--   psql -U postgres -d library_reservation -f database_setup.sql
-- =============================================================

-- ── Drop tables if they already exist (for a clean re-run) ──
DROP TABLE IF EXISTS RoomAmenity  CASCADE;
DROP TABLE IF EXISTS Reservation  CASCADE;
DROP TABLE IF EXISTS Amenity      CASCADE;
DROP TABLE IF EXISTS StudyRoom    CASCADE;
DROP TABLE IF EXISTS LibraryBranch CASCADE;
DROP TABLE IF EXISTS "User"       CASCADE;

-- ── 1. User ──────────────────────────────────────────────────
CREATE TABLE "User" (
    user_id          SERIAL PRIMARY KEY,
    name             VARCHAR(100)  NOT NULL,
    university_email VARCHAR(150)  NOT NULL UNIQUE,
    university_id    VARCHAR(50)   NOT NULL UNIQUE,
    password_hash    VARCHAR(255)  NOT NULL,
    role             VARCHAR(20)   NOT NULL CHECK (role IN ('Student','Faculty','Staff')),
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── 2. LibraryBranch ─────────────────────────────────────────
CREATE TABLE LibraryBranch (
    branch_id   SERIAL PRIMARY KEY,
    branch_name VARCHAR(100) NOT NULL UNIQUE,
    address     TEXT,
    phone       VARCHAR(20)
);

-- ── 3. StudyRoom ─────────────────────────────────────────────
CREATE TABLE StudyRoom (
    room_id     SERIAL PRIMARY KEY,
    room_number VARCHAR(20) NOT NULL,
    floor       INT,
    capacity    INT  NOT NULL CHECK (capacity > 0),
    status      VARCHAR(20) NOT NULL CHECK (status IN ('Available','Unavailable')),
    branch_id   INT NOT NULL,
    FOREIGN KEY (branch_id) REFERENCES LibraryBranch(branch_id) ON DELETE CASCADE
);

-- ── 4. Amenity ───────────────────────────────────────────────
CREATE TABLE Amenity (
    amenity_id   SERIAL PRIMARY KEY,
    amenity_name VARCHAR(100) NOT NULL UNIQUE,
    description  TEXT
);

-- ── 5. RoomAmenity (junction) ────────────────────────────────
CREATE TABLE RoomAmenity (
    room_id    INT,
    amenity_id INT,
    PRIMARY KEY (room_id, amenity_id),
    FOREIGN KEY (room_id)    REFERENCES StudyRoom(room_id) ON DELETE CASCADE,
    FOREIGN KEY (amenity_id) REFERENCES Amenity(amenity_id)  ON DELETE CASCADE
);

-- ── 6. Reservation ───────────────────────────────────────────
CREATE TABLE Reservation (
    reservation_id SERIAL PRIMARY KEY,
    date           DATE   NOT NULL,
    start_time     TIME   NOT NULL,
    end_time       TIME   NOT NULL,
    attendees      INT    NOT NULL CHECK (attendees > 0),
    status         VARCHAR(20) NOT NULL
                   CHECK (status IN ('Pending','Confirmed','Cancelled','Completed')),
    user_id        INT NOT NULL,
    room_id        INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES "User"(user_id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES StudyRoom(room_id) ON DELETE CASCADE,
    UNIQUE (room_id, date, start_time)
);

-- =============================================================
-- SEED DATA
-- All demo users have password: password123

-- =============================================================

-- Library Branches
INSERT INTO LibraryBranch (branch_name, address, phone) VALUES
    ('Hayden Library',      '300 E Orange St, Tempe, AZ 85281',             '480-965-3605'),
    ('Noble Library',       '601 E Tyler Mall, Tempe, AZ 85281',            '480-965-4513'),
    ('Polytechnic Library', '7001 E Williams Field Rd, Mesa, AZ 85212',     '480-727-1037');

-- Amenities
INSERT INTO Amenity (amenity_name, description) VALUES
    ('Whiteboard',          'Wall-mounted porcelain dry-erase board'),
    ('4K Monitor',          '32-inch display with USB-C and HDMI inputs'),
    ('Video Conferencing',  'Jabra PanaCast camera and microphone system'),
    ('Accessible Seating',  'Height-adjustable desk and ergonomic chair');

-- Users  (password for ALL = "password123" stored as plain text for demo)
INSERT INTO "User" (name, university_email, university_id, password_hash, role) VALUES
    ('Jordan Smith',    'jsmith99@asu.edu',       '12000001', 'password123', 'Student'),
    ('Casey Johnson',   'cjohnson@asu.edu',       '12000002', 'password123', 'Student'),
    ('Dr. Alex Rivera', 'arivera@asu.edu',        '12000003', 'password123', 'Faculty'),
    ('Morgan Taylor',   'mtaylor@asu.edu',        '12000004', 'password123', 'Student'),
    ('Taylor Reed',     'treed_staff@asu.edu',    '90000001', 'password123', 'Staff');

-- Study Rooms
INSERT INTO StudyRoom (room_number, floor, capacity, status, branch_id) VALUES
    ('H101', 1, 4, 'Available',   1),
    ('H205', 2, 8, 'Available',   1),
    ('N302', 3, 2, 'Available',   2),
    ('P110', 1, 6, 'Available',   3);

-- Room ↔ Amenity links
INSERT INTO RoomAmenity (room_id, amenity_id) VALUES
    (1, 1), (1, 2),   -- H101: Whiteboard, 4K Monitor
    (2, 1), (2, 3),   -- H205: Whiteboard, Video Conferencing
    (3, 4),           -- N302: Accessible Seating
    (4, 1), (4, 2), (4, 3); -- P110: Whiteboard, 4K Monitor, Video Conferencing

-- Sample Reservations
INSERT INTO Reservation (date, start_time, end_time, attendees, status, user_id, room_id) VALUES
    (CURRENT_DATE + 1, '09:00:00', '11:00:00', 3, 'Confirmed', 1, 1),
    (CURRENT_DATE + 1, '14:00:00', '16:00:00', 1, 'Confirmed', 3, 3),
    (CURRENT_DATE + 2, '10:00:00', '12:00:00', 5, 'Confirmed', 2, 2);