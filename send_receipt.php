<?php
// send_receipt.php
// This securely accepts the order and the PDF from your HTML file and emails it.

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

// Read the incoming JSON data from Javascript
$inputJSON = file_get_contents("php://input");
$data = json_decode($inputJSON);

// Check if customer email and PDF data exist
if (!empty($data->order->customer->email) && !empty($data->pdfData)) {
    
    $order = $data->order;
    $to_email = $order->customer->email;
    $subject = "Your Receipt - Wholesale Store (Order #" . $order->id . ")";
    
    // Customize your text message body
    $message = "Hello " . $order->customer->name . ",\n\n";
    $message .= "Thank you for your purchase from Wholesale Store.\n";
    $message .= "Please find your official PDF Receipt attached to this email.\n\n";
    $message .= "Order ID: " . $order->id . "\n";
    $message .= "Total Paid: €" . number_format($order->total, 2) . "\n\n";
    $message .= "Best regards,\nThe Wholesale Store Team";

    // Extract and decode the base64 PDF
    // It strips out the "data:application/pdf;base64," prefix that javascript adds
    $pdf_base64 = str_replace('data:application/pdf;base64,', '', $data->pdfData);
    $pdf_base64 = str_replace(' ', '+', $pdf_base64); 
    
    // Create a boundary string for the email attachments (MIME boundary)
    $boundary = md5(time());
    
    // --- CONSTRUCT EMAIL HEADERS ---
    // Change these to your actual website domain!
    $headers = "From: usaidlogo@gmail.com\r\n";
    $headers .= "Reply-To: usaidlogo@gmail.com\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/mixed; boundary=\"" . $boundary . "\"\r\n";
    
    // --- CONSTRUCT EMAIL BODY ---
    // 1. Plain text section
    $body = "--" . $boundary . "\r\n";
    $body .= "Content-Type: text/plain; charset=\"utf-8\"\r\n";
    $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
    $body .= $message . "\r\n\r\n";
    
    // 2. PDF Attachment section
    $filename = "Receipt_" . $order->id . ".pdf";
    
    $body .= "--" . $boundary . "\r\n";
    $body .= "Content-Type: application/pdf; name=\"" . $filename . "\"\r\n";
    $body .= "Content-Disposition: attachment; filename=\"" . $filename . "\"\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    
    // Chunk split breaks the base64 string into proper lines for email servers
    $body .= chunk_split($pdf_base64) . "\r\n\r\n";
    $body .= "--" . $boundary . "--";

    // Use native PHP mail function
    if (mail($to_email, $subject, $body, $headers)) {
        echo json_encode(["status" => "success", "message" => "PDF Email sent successfully."]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Server mail() function failed."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing email or PDF data."]);
}
?>