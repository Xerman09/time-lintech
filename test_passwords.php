<?php
echo "Password hashes verification:\n";
echo str_repeat("-", 40) . "\n";
echo "admin verification with 'admin': " . (password_verify('admin', '$2y$10$6/V71b1OxsYtJgUTAuZQ4eszba2hE5ltGawKE2..WDojrhU7BySgO') ? 'true' : 'false') . "\n";
echo "admin verification with 'password': " . (password_verify('password', '$2y$10$6/V71b1OxsYtJgUTAuZQ4eszba2hE5ltGawKE2..WDojrhU7BySgO') ? 'true' : 'false') . "\n";
echo "edz verification with 'edz': " . (password_verify('edz', '$2y$10$ErXsb5WEoKNq2ZSckfnnauZbDniIxiKB5s3II5Xy9Erkr.T5DvcOm') ? 'true' : 'false') . "\n";
echo "mon verification with 'mon': " . (password_verify('mon', '$2y$10$uiyBHwtidPUWK9vlbJNZ.e3SplqRQwL7yaTI6WLjDPRQS25WC2P0C') ? 'true' : 'false') . "\n";
?>
