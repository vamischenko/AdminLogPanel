<?php

class Validator {
    private $errors = [];

    public function validate($data, $rules) {
        $this->errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;

            foreach ($fieldRules as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }

        return empty($this->errors);
    }

    private function applyRule($field, $value, $rule) {
        if (is_string($rule)) {
            $ruleName = $rule;
            $params = [];
        } else {
            $ruleName = $rule[0];
            $params = array_slice($rule, 1);
        }

        switch ($ruleName) {
            case 'required':
                if (empty($value) && $value !== '0') {
                    $this->errors[$field][] = "$field is required";
                }
                break;

            case 'string':
                if (!is_string($value)) {
                    $this->errors[$field][] = "$field must be a string";
                }
                break;

            case 'integer':
                if (!is_numeric($value) || (int)$value != $value) {
                    $this->errors[$field][] = "$field must be an integer";
                }
                break;

            case 'boolean':
                if (!is_bool($value) && $value !== 0 && $value !== 1 && $value !== '0' && $value !== '1') {
                    $this->errors[$field][] = "$field must be a boolean";
                }
                break;

            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = "$field must be a valid email";
                }
                break;

            case 'min':
                $min = $params[0];
                if (is_string($value) && strlen($value) < $min) {
                    $this->errors[$field][] = "$field must be at least $min characters";
                } elseif (is_numeric($value) && $value < $min) {
                    $this->errors[$field][] = "$field must be at least $min";
                }
                break;

            case 'max':
                $max = $params[0];
                if (is_string($value) && strlen($value) > $max) {
                    $this->errors[$field][] = "$field must not exceed $max characters";
                } elseif (is_numeric($value) && $value > $max) {
                    $this->errors[$field][] = "$field must not exceed $max";
                }
                break;

            case 'alpha':
                if (!ctype_alpha($value)) {
                    $this->errors[$field][] = "$field must contain only letters";
                }
                break;

            case 'alphanumeric':
                if (!ctype_alnum($value)) {
                    $this->errors[$field][] = "$field must contain only letters and numbers";
                }
                break;

            case 'in':
                if (!in_array($value, $params)) {
                    $this->errors[$field][] = "$field must be one of: " . implode(', ', $params);
                }
                break;

            case 'ip':
                if (!filter_var($value, FILTER_VALIDATE_IP)) {
                    $this->errors[$field][] = "$field must be a valid IP address";
                }
                break;

            case 'url':
                if (!filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->errors[$field][] = "$field must be a valid URL";
                }
                break;

            case 'regex':
                $pattern = $params[0];
                if (!preg_match($pattern, $value)) {
                    $this->errors[$field][] = "$field format is invalid";
                }
                break;
        }
    }

    public function getErrors() {
        return $this->errors;
    }

    public function getFirstError() {
        foreach ($this->errors as $field => $fieldErrors) {
            return $fieldErrors[0];
        }
        return null;
    }

    public static function sanitize($value, $type = 'string') {
        switch ($type) {
            case 'string':
                return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
            case 'email':
                return filter_var($value, FILTER_SANITIZE_EMAIL);
            case 'int':
                return (int)$value;
            case 'float':
                return (float)$value;
            case 'boolean':
                return (bool)$value;
            case 'url':
                return filter_var($value, FILTER_SANITIZE_URL);
            default:
                return $value;
        }
    }
}
