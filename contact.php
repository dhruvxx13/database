
<?php

// ============================================
// ELITE ESCAPE - CONTACT BOOKING SYSTEM
// ============================================

header("Content-Type: application/json; charset=UTF-8");

// ============================================
// CORS SETTINGS
// ============================================

$allowedOrigins = [
    "http://localhost:3000",
    "http://localhost:5173"
];

$origin = $_SERVER["HTTP_ORIGIN"] ?? "";

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: " . $origin);
}

header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);
    exit;
}

// ============================================
// DATABASE CONNECTION
// ============================================

try {

    require_once __DIR__ . "/db.php";

    // ========================================
    // RECEIVE REACT FORM DATA
    // ========================================
    // Important: React sends URLSearchParams
    // Therefore use $_POST, NOT json_decode()

    $name = trim($_POST["name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");

    $checkIn = trim($_POST["check_in"] ?? "");
    $checkOut = trim($_POST["check_out"] ?? "");

    $roomType = trim($_POST["room_type"] ?? "");

    $guests = filter_var(
        $_POST["guests"] ?? null,
        FILTER_VALIDATE_INT
    );

    $rooms = filter_var(
        $_POST["rooms"] ?? null,
        FILTER_VALIDATE_INT
    );

    $message = trim($_POST["message"] ?? "");

    // ========================================
    // VALIDATION
    // ========================================

    if ($name === "" || mb_strlen($name) > 100) {
        throw new InvalidArgumentException(
            "Please enter a valid full name."
        );
    }

    if (!preg_match("/^[0-9]{10}$/", $phone)) {
    http_response_code(422);

    echo json_encode([
        "success" => false,
        "message" => "Enter valid 10 digit mobile number."
    ]);

    exit;
}

    if (
        $email !== "" &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        throw new InvalidArgumentException(
            "Enter a valid email address."
        );
    }

    $allowedRoomTypes = [
        "Deluxe Room",
        "Premium Room",
        "Family Room",
        "Suite Room"
    ];

    if (!in_array($roomType, $allowedRoomTypes, true)) {
        throw new InvalidArgumentException(
            "Please select a valid room type."
        );
    }

    if ($guests === false || $guests < 1 || $guests > 6) {
        throw new InvalidArgumentException(
            "Select between 1 and 6 guests."
        );
    }

    if ($rooms === false || $rooms < 1 || $rooms > 4) {
        throw new InvalidArgumentException(
            "Select between 1 and 4 rooms."
        );
    }

    if (mb_strlen($message) > 2000) {
        throw new InvalidArgumentException(
            "Message cannot exceed 2000 characters."
        );
    }

    // ========================================
    // DATE VALIDATION
    // ========================================

    $today = date("Y-m-d");

    $in = DateTime::createFromFormat("!Y-m-d", $checkIn);
    $out = DateTime::createFromFormat("!Y-m-d", $checkOut);

    if (
        !$in ||
        !$out ||
        $in->format("Y-m-d") !== $checkIn ||
        $out->format("Y-m-d") !== $checkOut ||
        $checkIn < $today ||
        $checkOut <= $checkIn
    ) {
        throw new InvalidArgumentException(
            "Please select valid check-in and check-out dates."
        );
    }

    // ========================================
    // INSERT DATA INTO CONTACT TABLE
    // ========================================

    $sql = "INSERT INTO `contact`
    (
        `Full_Name`,
        `Mobile_No`,
        `Email_Address`,
        `Check_In`,
        `Check_Out`,
        `Room_Type`,
        `Guests`,
        `No_Rooms`,
        `Request`
    )
    VALUES
    (
        :name,
        :phone,
        :email,
        :check_in,
        :check_out,
        :room_type,
        :guests,
        :rooms,
        :request
    )";

    $stmt = $conn->prepare($sql);

    $stmt->execute([

        ":name" => $name,
        ":phone" => $phone,
        ":email" => $email,
        ":check_in" => $checkIn,
        ":check_out" => $checkOut,
        ":room_type" => $roomType,
        ":guests" => (string)$guests,
        ":rooms" => (string)$rooms,
        ":request" => $message

    ]);

    // ========================================
    // SUCCESS RESPONSE
    // ========================================

    http_response_code(201);

    echo json_encode([
        "success" => true,
        "message" => "Your booking has been saved successfully!",
        "booking_id" => $conn->lastInsertId()
    ]);

} catch (InvalidArgumentException $e) {

    http_response_code(422);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);

} catch (Throwable $e) {

    error_log("Elite Escape Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to save booking. Please check database connection and table structure."
    ]);

}

?>
