<?php
$name = "";
$grossIncome = "";
$deductions = "";
$filingStatus = "";
$filingStatusLabel = "";
$errors = [];
$resultsReady = false;
$displayName = "";
$grossIncomeNum = 0;
$deductionsNum = 0;
$deductionsUsed = 0;
$adjustedGrossIncome = 0;
$tax10 = 0;
$tax12 = 0;
$tax22 = 0;
$tax24 = 0;
$tax32 = 0;
$tax35 = 0;
$tax37 = 0;
$totalTaxes = 0;
$taxPercentGross = 0;
$taxPercentAGI = 0;
$standardDeduction = 15000;
$limit10 = 11925;
$limit12 = 48475;
$limit22 = 103350;
$limit24 = 197300;
$limit32 = 250525;
$limit35 = 626350;


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST["name"];
    $grossIncome = $_POST["grossIncome"];
    $deductions = $_POST["deductions"];
    $filingStatus = $_POST["filingStatus"];

    // determine standard deduction and bracket limits based on filing status
    switch ($filingStatus) {
        case "single":
            $standardDeduction = 15000;
            $filingStatusLabel = "Single";
            $limit10 = 11925;
            $limit12 = 48475;
            $limit22 = 103350;
            $limit24 = 197300;
            $limit32 = 250525;
            $limit35 = 626350;
            break;

        case "married_joint":
            $standardDeduction = 30000;
            $filingStatusLabel = "Married Filing Jointly";
            $limit10 = 23850;
            $limit12 = 96950;
            $limit22 = 206700;
            $limit24 = 394600;
            $limit32 = 501050;
            $limit35 = 751600;
            break;

        case "married_separate":
            $standardDeduction = 15000;
            $filingStatusLabel = "Married Filing Separately";
            $limit10 = 11925;
            $limit12 = 48475;
            $limit22 = 103350;
            $limit24 = 197300;
            $limit32 = 250525;
            $limit35 = 375800;
            break;

        case "head_household":
            $standardDeduction = 22500;
            $filingStatusLabel = "Head of Household";
            $limit10 = 17000;
            $limit12 = 64850;
            $limit22 = 103350;
            $limit24 = 197300;
            $limit32 = 250500;
            $limit35 = 626350;
            break;

        default:
            $standardDeduction = 15000;
            $filingStatusLabel = "Single";
            $limit10 = 11925;
            $limit12 = 48475;
            $limit22 = 103350;
            $limit24 = 197300;
            $limit32 = 250525;
            $limit35 = 626350;
    }

    //PHP file validates inputs as correct types
    if (!is_numeric($grossIncome)) {
        $errors[] = "Gross income must be numeric.";
    }

    if (!is_numeric($deductions)) {
        $errors[] = "Total deductions must be numeric.";
    }

    if (count($errors) == 0) {
        $displayName = htmlspecialchars($name); //uses html special characters before displaying the name
        $grossIncomeNum = floatval($grossIncome);
        $deductionsNum = floatval($deductions);

        
        //calculations
        //If the users deductions are less than the standard deduction, use the standard deduction when calculating the adjusted gross income.
        if ($deductionsNum < $standardDeduction) {
            $deductionsUsed = $standardDeduction;
        } else {
            $deductionsUsed = $deductionsNum;
        }

        $adjustedGrossIncome = $grossIncomeNum - $deductionsUsed;

        //anything negative defaults to 0
        if ($adjustedGrossIncome < 0) {
            $adjustedGrossIncome = 0; 
        }

        $remainingIncome = $adjustedGrossIncome;

        //Taxes calculated correct for EACH bracket 
        // 10% bracket
        $bracketAmount = min($remainingIncome, $limit10);
        $tax10 = $bracketAmount * 0.10;
        $remainingIncome -= $bracketAmount;

        // 12% bracket
        if ($remainingIncome > 0) {
            $bracketAmount = min($remainingIncome, $limit12 - $limit10);
            $tax12 = $bracketAmount * 0.12;
            $remainingIncome -= $bracketAmount;
        }

        // 22% bracket
        if ($remainingIncome > 0) {
            $bracketAmount = min($remainingIncome, $limit22 - $limit12);
            $tax22 = $bracketAmount * 0.22;
            $remainingIncome -= $bracketAmount;
        }

        // 24% bracket
        if ($remainingIncome > 0) {
            $bracketAmount = min($remainingIncome, $limit24 - $limit22);
            $tax24 = $bracketAmount * 0.24;
            $remainingIncome -= $bracketAmount;
        }

        // 32% bracket
        if ($remainingIncome > 0) {
            $bracketAmount = min($remainingIncome, $limit32 - $limit24);
            $tax32 = $bracketAmount * 0.32;
            $remainingIncome -= $bracketAmount;
        }

        // 35% bracket
        if ($remainingIncome > 0) {
            $bracketAmount = min($remainingIncome, $limit35 - $limit32);
            $tax35 = $bracketAmount * 0.35;
            $remainingIncome -= $bracketAmount;
        }

        // 37% bracket
        if ($remainingIncome > 0) {
            $tax37 = $remainingIncome * 0.37;
        }

        $totalTaxes = $tax10 + $tax12 + $tax22 + $tax24 + $tax32 + $tax35 + $tax37;

        if ($grossIncomeNum > 0) {
            $taxPercentGross = ($totalTaxes / $grossIncomeNum) * 100;
        }

        if ($adjustedGrossIncome > 0) {
            $taxPercentAGI = ($totalTaxes / $adjustedGrossIncome) * 100;
        }

        $resultsReady = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Federal Income Tax Calculator</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="page-wrapper">
    <div class="container">
        <h1>Federal Income Tax Calculator</h1>
        <p><em>Note: This calculator is made for a class project and should not be used in real tax filing calculations.</em></p>

        <!-- Forms with all required inputs -->
        <form method="post" action="" class="tax-form">

            <!-- uses html special characters before displaying the name -->
            <label for="name">Name</label>
            <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($name); ?>">

            <label for="grossIncome">Gross Income</label>
            <input type="text" name="grossIncome" id="grossIncome" value="<?php echo htmlspecialchars($grossIncome); ?>">

            <label for="deductions">Total Deductions</label>
            <input type="text" name="deductions" id="deductions" value="<?php echo htmlspecialchars($deductions); ?>">

            <label for="filingStatus">Filing Status</label>
                <select name="filingStatus" id="filingStatus">
                    <option value="single" <?php if ($filingStatus == "single") echo "selected"; ?>>Single</option>
                    <option value="married_joint" <?php if ($filingStatus == "married_joint") echo "selected"; ?>>Married Filing Jointly</option>
                    <option value="married_separate" <?php if ($filingStatus == "married_separate") echo "selected"; ?>>Married Filing Separately</option>
                    <option value="head_household" <?php if ($filingStatus == "head_household") echo "selected"; ?>>Head of Household</option>
                </select>

            <input type="submit" value="Calculate Taxes">
        </form>

        

    <?php
    if (count($errors) > 0) {
        foreach ($errors as $error) {
            echo "<p class='error'>$error</p>";
        }
    }
    ?>

    <?php if ($resultsReady) : ?>
        <div class="results">
            <h2>Tax Calculator Results for <?php echo $displayName; ?></h2>
            <p>Gross Income : $<?php echo number_format($grossIncomeNum, 2); ?></p>
            <p>Total Deductions : $<?php echo number_format($deductionsUsed, 2); ?></p>
            <p>Adjusted Gross Income : $<?php echo number_format($adjustedGrossIncome, 2); ?></p>
            <p>Filing Status : <?php echo htmlspecialchars($filingStatusLabel); ?></p>
            <p><em>Note: If your entered deductions are less than the standard deduction ($<?php echo number_format($standardDeduction, 2); ?>), the standard deduction is used instead. This may cause the deduction amount to appear larger than your actual income, resulting in $0 taxable income.</em></p>
            <!-- Taxes calculated correct for EACH bracket and displayed -->
            <p>Taxes Owed at 10% bracket : $<?php echo number_format($tax10, 2); ?></p>
            <p>Taxes Owed at 12% bracket : $<?php echo number_format($tax12, 2); ?></p>
            <p>Taxes Owed at 22% bracket : $<?php echo number_format($tax22, 2); ?></p>
            <p>Taxes Owed at 24% bracket : $<?php echo number_format($tax24, 2); ?></p>
            <p>Taxes Owed at 32% bracket : $<?php echo number_format($tax32, 2); ?></p>
            <p>Taxes Owed at 35% bracket : $<?php echo number_format($tax35, 2); ?></p>
            <p>Taxes Owed at 37% bracket : $<?php echo number_format($tax37, 2); ?></p>

            <p><strong>Total Taxes Owed : $<?php echo number_format($totalTaxes, 2); ?></strong></p>
            <p>Taxes Owed as percentage of gross income : <?php echo number_format($taxPercentGross, 2); ?>%</p>
            <p>Taxes Owed as percentage of adjusted gross income : <?php echo number_format($taxPercentAGI, 2); ?>%</p>
        </div>
    <?php endif; ?>
</div>
</body>
</html>