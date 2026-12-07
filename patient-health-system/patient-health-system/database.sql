-- MediTrack: Patient Health Record System
-- Import this file in phpMyAdmin (Import tab) or run: mysql -u root -p < database.sql

CREATE DATABASE IF NOT EXISTS patient_health_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE patient_health_db;

CREATE TABLE IF NOT EXISTS patients (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  phone         VARCHAR(20)  NOT NULL,
  dob           DATE         NOT NULL,
  gender        ENUM('Male','Female','Other') NOT NULL,
  blood_group   VARCHAR(3)   DEFAULT NULL,
  allergies     TEXT         DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_patients_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_records (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id     INT UNSIGNED NOT NULL,
  visit_date     DATE         NOT NULL,
  doctor_name    VARCHAR(100) NOT NULL,
  symptoms       TEXT         NOT NULL,
  diagnosis      VARCHAR(255) NOT NULL,
  treatment      TEXT         DEFAULT NULL,
  medication     TEXT         DEFAULT NULL,
  blood_pressure VARCHAR(10)  DEFAULT NULL,
  weight_kg      DECIMAL(5,2) DEFAULT NULL,
  temperature_c  DECIMAL(4,1) DEFAULT NULL,
  notes          TEXT         DEFAULT NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_records_patient (patient_id, visit_date),
  CONSTRAINT fk_records_patient FOREIGN KEY (patient_id)
    REFERENCES patients (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
