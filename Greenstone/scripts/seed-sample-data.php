<?php
/**
 * Seed Sample Data for Testing
 * Creates sample users, transactions, KYC requests, and loans
 */

require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance();

try {
    $db->beginTransaction();
    
    // Get existing users
    $stmt = $db->query("SELECT id FROM users WHERE role = 'user' LIMIT 5");
    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($users)) {
        echo "No users found. Please create users first through the Identity Service.\n";
        exit;
    }
    
    echo "Seeding sample data...\n";
    
    // Create sample transactions
    $transactionTypes = ['deposit', 'withdrawal', 'transfer', 'p2p', 'bill_payment'];
    $statuses = ['completed', 'processing', 'pending'];
    
    foreach ($users as $userId) {
        // Get user's account
        $stmt = $db->prepare("SELECT id FROM accounts WHERE user_id = :user_id LIMIT 1");
        $stmt->execute(['user_id' => $userId]);
        $account = $stmt->fetch();
        
        if (!$account) continue;
        
        // Create 5-10 random transactions per user
        $numTransactions = rand(5, 10);
        for ($i = 0; $i < $numTransactions; $i++) {
            $txnId = Database::generateUUID();
            $txnNumber = Database::generateTransactionId();
            $type = $transactionTypes[array_rand($transactionTypes)];
            $amount = rand(10, 5000) + (rand(0, 99) / 100);
            $status = $statuses[array_rand($statuses)];
            
            $stmt = $db->prepare("
                INSERT INTO transactions (id, transaction_id, user_id, account_id, type, amount, status, description, created_at)
                VALUES (:id, :txn_id, :user_id, :account_id, :type, :amount, :status, :description, DATE_SUB(NOW(), INTERVAL :days_ago DAY))
            ");
            $stmt->execute([
                'id' => $txnId,
                'txn_id' => $txnNumber,
                'user_id' => $userId,
                'account_id' => $account['id'],
                'type' => $type,
                'amount' => $amount,
                'status' => $status,
                'description' => ucfirst($type) . ' transaction',
                'days_ago' => rand(0, 30)
            ]);
        }
        
        // Update account balance
        $stmt = $db->prepare("
            UPDATE accounts 
            SET balance = (
                SELECT COALESCE(SUM(CASE WHEN type IN ('deposit', 'dividend') THEN amount ELSE -amount END), 0)
                FROM transactions 
                WHERE account_id = :account_id AND status = 'completed'
            )
            WHERE id = :account_id
        ");
        $stmt->execute(['account_id' => $account['id']]);
    }
    
    echo "✓ Created sample transactions\n";
    
    // Create sample KYC requests
    $kycUsers = array_slice($users, 0, min(5, count($users)));
    $docTypes = ['passport', 'driving_license', 'national_id'];
    $countries = ['US', 'UK', 'CA'];
    
    foreach ($kycUsers as $userId) {
        $kycId = Database::generateUUID();
        $docType = $docTypes[array_rand($docTypes)];
        $country = $countries[array_rand($countries)];
        $status = rand(0, 2) === 0 ? 'pending' : (rand(0, 1) === 0 ? 'approved' : 'rejected');
        
        $stmt = $db->prepare("
            INSERT INTO kyc_requests (id, user_id, document_type, document_country, status, submitted_at)
            VALUES (:id, :user_id, :doc_type, :country, :status, DATE_SUB(NOW(), INTERVAL :hours_ago HOUR))
        ");
        $stmt->execute([
            'id' => $kycId,
            'user_id' => $userId,
            'doc_type' => $docType,
            'country' => $country,
            'status' => $status,
            'hours_ago' => rand(0, 72)
        ]);
    }
    
    echo "✓ Created sample KYC requests\n";
    
    // Create sample loans
    $loanUsers = array_slice($users, 0, min(3, count($users)));
    $loanTypes = ['personal', 'business', 'mortgage', 'auto'];
    $statuses = ['pending', 'underwriting', 'approved', 'active'];
    
    foreach ($loanUsers as $userId) {
        $loanId = Database::generateUUID();
        $loanNumber = 'LN-' . strtoupper(substr(md5(uniqid()), 0, 8));
        $loanType = $loanTypes[array_rand($loanTypes)];
        $amount = rand(5000, 500000);
        $interestRate = rand(3, 12) + (rand(0, 99) / 100);
        $termMonths = [12, 24, 36, 48, 60][array_rand([12, 24, 36, 48, 60])];
        $status = $statuses[array_rand($statuses)];
        $creditScore = rand(600, 850);
        
        $stmt = $db->prepare("
            INSERT INTO loans (id, loan_number, user_id, loan_type, amount, interest_rate, term_months, credit_score, status, outstanding_balance, created_at)
            VALUES (:id, :loan_number, :user_id, :loan_type, :amount, :interest_rate, :term_months, :credit_score, :status, 
                    CASE WHEN :status IN ('approved', 'active') THEN :amount ELSE 0 END, 
                    DATE_SUB(NOW(), INTERVAL :days_ago DAY))
        ");
        $stmt->execute([
            'id' => $loanId,
            'loan_number' => $loanNumber,
            'user_id' => $userId,
            'loan_type' => $loanType,
            'amount' => $amount,
            'interest_rate' => $interestRate,
            'term_months' => $termMonths,
            'credit_score' => $creditScore,
            'status' => $status,
            'days_ago' => rand(0, 60)
        ]);
    }
    
    echo "✓ Created sample loans\n";
    
    $db->commit();
    echo "\n✓ Sample data seeded successfully!\n";
    
} catch (Exception $e) {
    $db->rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}

