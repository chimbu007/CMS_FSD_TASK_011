<?php

namespace App\Controllers;

use App\Models\Patient;
use App\Helpers\Response;

class PatientController {
    private $patientModel;

    public function __construct() {
        $this->patientModel = new Patient();
    }

    // Get patients belonging ONLY to the logged-in user
    public function index($request) {
        $userId = $request['user']['user_id'] ?? null;
        if (!$userId) {
            Response::error("Unauthorized user context", 401);
        }

        $patients = $this->patientModel->allByUser($userId);
        Response::success("Patients fetched successfully", $patients, 200);
    }

    // Create new patient under the logged-in user
    public function create($request) {
        $userId = $request['user']['user_id'] ?? null;
        if (!$userId) {
            Response::error("Unauthorized user context", 401);
        }

        $body = $request['body'] ?? [];

        $name = trim($body['name'] ?? '');
        $age = $body['age'] ?? null;
        $gender = trim($body['gender'] ?? '');
        $phone = trim($body['phone'] ?? '');
        $address = trim($body['address'] ?? '');

        // Validation
        if (empty($name) || $age === null || empty($gender)) {
            Response::error("Name, age, and gender are required fields", 400);
        }

        if (!is_numeric($age) || (int)$age <= 0) {
            Response::error("Age must be a valid positive number", 400);
        }

        $patientId = $this->patientModel->create([
            'user_id' => $userId,
            'name' => $name,
            'age' => (int)$age,
            'gender' => $gender,
            'phone' => $phone,
            'address' => $address
        ]);

        if ($patientId) {
            $newPatient = $this->patientModel->findByUser($patientId, $userId);
            Response::success("Patient created successfully", $newPatient, 201);
        } else {
            Response::error("Failed to create patient record", 500);
        }
    }

    // Show specific patient if it belongs to logged-in user
    public function show($request, $id) {
        $userId = $request['user']['user_id'] ?? null;
        if (!$userId) {
            Response::error("Unauthorized user context", 401);
        }

        $patient = $this->patientModel->findByUser($id, $userId);
        if (!$patient) {
            Response::error("Patient not found or unauthorized access", 404);
        }
        Response::success("Patient details fetched", $patient, 200);
    }

    // Update patient if it belongs to logged-in user
    public function update($request, $id) {
        $userId = $request['user']['user_id'] ?? null;
        if (!$userId) {
            Response::error("Unauthorized user context", 401);
        }

        $patient = $this->patientModel->findByUser($id, $userId);
        if (!$patient) {
            Response::error("Patient not found or unauthorized access", 404);
        }

        $body = $request['body'] ?? [];
        if (empty($body)) {
            Response::error("No fields provided for update", 400);
        }

        $updated = $this->patientModel->updateByUser($id, $userId, $body);
        if ($updated) {
            $updatedPatient = $this->patientModel->findByUser($id, $userId);
            Response::success("Patient record updated successfully", $updatedPatient, 200);
        } else {
            Response::error("Failed to update patient record or no changes made", 400);
        }
    }

    // Delete patient if it belongs to logged-in user
    public function delete($request, $id) {
        $userId = $request['user']['user_id'] ?? null;
        if (!$userId) {
            Response::error("Unauthorized user context", 401);
        }

        $patient = $this->patientModel->findByUser($id, $userId);
        if (!$patient) {
            Response::error("Patient not found or unauthorized access", 404);
        }

        $deleted = $this->patientModel->deleteByUser($id, $userId);
        if ($deleted) {
            Response::success("Patient record deleted successfully", null, 200);
        } else {
            Response::error("Failed to delete patient record", 500);
        }
    }
}
