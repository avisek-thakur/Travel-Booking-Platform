<?php
include("../conn.php");
include("../model/travel_package.php"); 
include("../middleware/authMiddleware.php");
include("./header.php");

$id = isset($_GET['id']) ? $_GET['id'] : null;
$activityObj = new Travel($conn);
$activity = $activityObj->getTravelPackageById($id); 

if (!$activity) {
    die("Activity not found.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $desc = $_POST['description'];
    $duration = $_POST['duration'];
    $location = $_POST['location'];
    $price = $_POST['price'];
    $slots_count = $_POST['totalSlots'];
    $starting_date = $_POST['starting_date'];
    $arrivalTime = $_POST['arrivalTime'];

    if ($activityObj->updateFullActivity($id, $name, $desc, $duration,$location,$price,$slots_count,$starting_date,$arrivalTime)) {
        header("Location: managePackage.php?status=success");
        exit();
    }
}
?>

<style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: sans-serif;
        background-color: #f1f5f9;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
    }

    main.card {
        width: 100%;
        max-width: 672px;
        background-color: #ffffff;
        border: 1px solid #f1f5f9;
        box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        border-radius: 24px;
        overflow: hidden;
    }

    .card-header {
        padding: 24px 32px;
        border-bottom: 1px solid #f1f5f9;
        background-color: #f8fafc;
    }

    .card-header h2 {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 1.5rem;
        font-weight: 800;
        color: #1e293b;
    }

    .icon-badge {
        padding: 8px;
        font-size: 0.875rem;
        color: #ffffff;
        background-color: #ef4444;
        border-radius: 8px;
    }

    .card-header p {
        margin-top: 4px;
        font-size: 0.875rem;
        color: #94a3b8;
    }

    .form-body {
        padding: 32px;
    }

    .section {
        margin-bottom: 32px;
    }

    .section-label {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 16px;
    }

    .section-label .bar {
        width: 4px;
        height: 16px;
        background-color: #ef4444;
        border-radius: 999px;
    }

    .section-label h3 {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: #94a3b8;
    }

    .grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .col-span-2 {
        grid-column: span 2;
    }

    .field label {
        display: block;
        margin-bottom: 4px;
        margin-left: 4px;
        font-size: 0.875rem;
        font-weight: 600;
        color: #334155;
    }

    .input-wrapper {
        position: relative;
    }

    .input-wrapper i,
    .input-wrapper span.prefix {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 0.75rem;
        color: #94a3b8;
        pointer-events: none;
    }

    .input-wrapper span.prefix {
        font-size: 0.875rem;
        font-weight: 700;
    }

    .input-wrapper input {
        width: 100%;
        padding: 12px 16px 12px 40px;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
        font-size: 0.95rem;
        color: #1e293b;
    }

    .input-wrapper input.pl-14 {
        padding-left: 56px;
    }

    .input-wrapper input:focus {
        border-color: #ef4444;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.15);
    }

    textarea.styled {
        width: 100%;
        padding: 12px 16px;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        outline: none;
        resize: none;
        font-size: 0.95rem;
        color: #1e293b;
        transition: border-color 0.2s, box-shadow 0.2s;
        font-family: inherit;
    }

    textarea.styled:focus {
        border-color: #ef4444;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.15);
    }

    .form-actions {
        display: flex;
        align-items: center;
        gap: 16px;
        padding-top: 24px;
        border-top: 1px solid #f1f5f9;
    }

    .btn-submit {
        flex: 2;
        padding: 16px;
        background-color: #ef4444;
        color: #ffffff;
        font-weight: 700;
        border-radius: 16px;
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 1rem;
        transition: background-color 0.2s, box-shadow 0.2s, transform 0.1s;
    }

    .btn-submit:hover {
        background-color: #dc2626;
        box-shadow: 0 8px 20px rgba(239, 68, 68, 0.3);
    }

    .btn-submit:active {
        transform: scale(0.98);
    }

    .btn-cancel {
        flex: 1;
        padding: 16px;
        background-color: #f1f5f9;
        color: #94a3b8;
        font-weight: 700;
        border-radius: 16px;
        text-align: center;
        text-decoration: none;
        font-size: 1rem;
        transition: background-color 0.2s;
        display: block;
    }

    .btn-cancel:hover {
        background-color: #e2e8f0;
    }
</style>

<main class="card">
    <div class="card-header">
        <h2>
            <div class="icon-badge">
                <i class="fas fa-pen-to-square"></i>
            </div>
            Edit Travel Package
        </h2>
        <p>Update travel package details.</p>
    </div>

    <form action="" method="POST" class="form-body">
        
        <div class="section">
            <div class="section-label">
                <span class="bar"></span>
                <h3>Basic Information</h3>
            </div>
            
            <div class="grid">
                <div class="col-span-2 field">
                    <label>Package Name</label>
                    <div class="input-wrapper">
                        <i class="fas fa-tag"></i>
                        <input type="text" name="name" value="<?= htmlspecialchars($activity['name']) ?>" placeholder="e.g. White Water Rafting">
                    </div>
                </div>

                <div class="col-span-2 field">
                    <label>Description</label>
                    <textarea name="description" rows="3" class="styled" placeholder="Describe the adventure..."><?= htmlspecialchars($activity['description']) ?></textarea>
                </div>

                <div class="field">
                    <label>Duration</label>
                    <div class="input-wrapper">
                        <i class="fa-regular fa-clock"></i>
                        <input type="number" step="0.01" name="duration" value="<?= $activity['duration'] ?>" class="pl-14">
                    </div>
                </div>

                <div class="field">
                    <label>Location</label>
                    <div class="input-wrapper">
                        <i class="fas fa-location-dot"></i>
                        <input type="text" name="location" value="<?= $activity['location'] ?>">
                    </div>
                </div>

                <div class="field">
                    <label>Price (Nrs.)</label>
                    <div class="input-wrapper">
                        <span class="prefix">Nrs.</span>
                        <input type="number" step="0.01" name="price" value="<?= $activity['price'] ?>" class="pl-14">
                    </div>
                </div>

                <div class="field">
                    <label>Total Slots</label>
                    <div class="input-wrapper">
                        <i class="fas fa-users"></i>
                        <input type="number" name="totalSlots" value="<?= $activity['totalSlots'] ?>">
                    </div>
                </div>

                <div class="field">
                    <label>Arrival Time</label>
                    <div class="input-wrapper">
                        <i class="fas fa-clock"></i>
                        <input type="time" name="arrivalTime" value="<?= $activity['arrivalTime'] ?>">
                    </div>
                </div>

                <div class="field">
                    <label>Starting Date</label>
                    <div class="input-wrapper">
                        <i class="fas fa-calendar"></i>
                        <input type="date" name="starting_date" value="<?= $activity['starting_date'] ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-submit">
                <i class="fas fa-check-circle"></i> Update Activity
            </button>
            <a href="manageActivity.php" class="btn-cancel">Cancel</a>
        </div>
    </form>
</main>