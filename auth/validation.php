<?php
// validation.php

function validate_employee_input($data) {
    $errors = [];

    if (empty(trim($data['name'] ?? ''))) {
        $errors[] = "Employee name is required";
    }
    if (empty(trim($data['dept'] ?? ''))) {
        $errors[] = "Department is required";
    }

    return $errors;
}

function validate_user_input($data) {
    $errors = [];

    if (empty(trim($data['username'] ?? ''))) {
        $errors[] = "Username is required";
    }
    if (empty(trim($data['password'] ?? ''))) {
        $errors[] = "Password is required";
    }
    if (!empty($data['role']) && !in_array($data['role'], ['admin','user'])) {
        $errors[] = "Invalid role value";
    }

    return $errors;
}
