<?php
// Generate hashed passwords for the SQL file
$password = 'password1';
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

echo "Hashed password for 'password1':\n";
echo $hashedPassword . "\n\n";

// For the SQL file, you can use this output to update the password hashes
// The hash will be different each time you run this script, but all will work for 'password1'

// Example of how to verify (you can test this to confirm it works)
if (password_verify('password1', $hashedPassword)) {
    echo "Password verification works with the generated hash!\n";
} else {
    echo "Password verification failed!\n";
}

// To use in your SQL, the hash will look something like this:
// $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
// But each time you run this script, you'll get a different but valid hash
?>
