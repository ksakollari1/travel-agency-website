<?php
// Disable error reporting in production
error_reporting(0);
ini_set('display_errors', 0);

// Set content type to JSON
header('Content-Type: application/json');

// Function to sanitize input data
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to validate email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Function to validate phone number
function validate_phone($phone) {
    return preg_match('/^[\d\s\-\+\(\)]+$/', $phone) && strlen(preg_replace('/[^\d]/', '', $phone)) >= 10;
}

// Initialize response array
$response = array(
    'success' => false,
    'message' => ''
);

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get and sanitize form data
    $name = isset($_POST['name']) ? sanitize_input($_POST['name']) : '';
    $email = isset($_POST['email']) ? sanitize_input($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitize_input($_POST['phone']) : '';
    $destination = isset($_POST['destination']) ? sanitize_input($_POST['destination']) : '';
    $checkin = isset($_POST['checkin']) ? sanitize_input($_POST['checkin']) : '';
    $checkout = isset($_POST['checkout']) ? sanitize_input($_POST['checkout']) : '';
    $travelers = isset($_POST['travelers']) ? sanitize_input($_POST['travelers']) : '';
    $budget = isset($_POST['budget']) ? sanitize_input($_POST['budget']) : 'Not specified';
    $message = isset($_POST['message']) ? sanitize_input($_POST['message']) : 'No special requests';
    
    // Validate required fields
    $errors = array();
    
    if (empty($name) || strlen($name) < 2) {
        $errors[] = 'Please enter a valid name';
    }
    
    if (!validate_email($email)) {
        $errors[] = 'Please enter a valid email address';
    }
    
    if (!validate_phone($phone)) {
        $errors[] = 'Please enter a valid phone number';
    }
    
    if (empty($destination)) {
        $errors[] = 'Please select a destination';
    }
    
    if (empty($checkin) || empty($checkout)) {
        $errors[] = 'Please select check-in and check-out dates';
    }
    
    if (empty($travelers) || $travelers < 1 || $travelers > 20) {
        $errors[] = 'Please enter a valid number of travelers';
    }
    
    // Check if checkout date is after checkin date
    if (!empty($checkin) && !empty($checkout)) {
        $checkin_timestamp = strtotime($checkin);
        $checkout_timestamp = strtotime($checkout);
        
        if ($checkout_timestamp <= $checkin_timestamp) {
            $errors[] = 'Check-out date must be after check-in date';
        }
    }
    
    // If there are validation errors, return them
    if (!empty($errors)) {
        $response['message'] = implode('. ', $errors);
        echo json_encode($response);
        exit;
    }
    
    // Prepare email content
    // TODO: Move email address to configuration file or environment variable
    $to = 'info@travelworld.com'; // Replace with your email
    $subject = 'New Booking Request from ' . $name;
    
    $email_content = "
    New Booking Request
    ===================
    
    Customer Information:
    --------------------
    Name: $name
    Email: $email
    Phone: $phone
    
    Booking Details:
    ---------------
    Destination: $destination
    Check-in Date: $checkin
    Check-out Date: $checkout
    Number of Travelers: $travelers
    Budget Range: $budget
    
    Special Requests:
    ----------------
    $message
    
    ---
    This booking request was submitted through the TravelWorld website.
    ";
    
    $headers = "From: $email\r\n";
    $headers .= "Reply-To: $email\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Try to send email
    $mail_sent = @mail($to, $subject, $email_content, $headers);
    
    // Log booking to a file (optional)
    $log_entry = date('Y-m-d H:i:s') . " - Booking request from $name ($email) for $destination\n";
    @file_put_contents('bookings.log', $log_entry, FILE_APPEND);
    
    // Send confirmation email to customer
    $customer_subject = 'Booking Request Confirmation - TravelWorld';
    $customer_message = "
    Dear $name,
    
    Thank you for your interest in TravelWorld!
    
    We have received your booking request for $destination.
    
    Booking Details:
    - Check-in: $checkin
    - Check-out: $checkout
    - Number of Travelers: $travelers
    
    Our travel consultants will review your request and contact you within 24 hours at $email or $phone.
    
    If you have any immediate questions, please don't hesitate to contact us:
    Phone: +1 (555) 123-4567
    Email: info@travelworld.com
    
    Best regards,
    The TravelWorld Team
    ";
    
    $customer_headers = "From: info@travelworld.com\r\n";
    $customer_headers .= "Reply-To: info@travelworld.com\r\n";
    
    @mail($email, $customer_subject, $customer_message, $customer_headers);
    
    // Set success response
    $response['success'] = true;
    $response['message'] = 'Thank you for your booking request! We will contact you shortly at ' . $email;
    
} else {
    $response['message'] = 'Invalid request method';
}

// Return JSON response
echo json_encode($response);
?>
