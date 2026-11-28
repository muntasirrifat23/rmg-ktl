<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hourly Production Report</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous">

  <style>
    body {
      background: linear-gradient(145deg, #dceaf5 0%, #e9f2f9 100%);
      font-family: 'Poppins', 'Segoe UI', system-ui, 'Inter', -apple-system, BlinkMacSystemFont, 'Roboto', sans-serif;
      position: relative;
      min-height: 100vh;
    }

    body::before {
      content: "";
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-image: radial-gradient(rgba(25, 60, 90, 0.03) 1.5px, transparent 1.5px);
      background-size: 28px 28px;
      pointer-events: none;
      z-index: 0;
    }

    .report-container {
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }

    /* CARD */
    .card {
      border-radius: 18px;
      box-shadow: 0 20px 40px rgba(27, 38, 76, 0.08);
      padding: 40px;
      background-color: white;
      max-width: 780px;
      width: 100%;
    }

    .card-title {
      color: #343a40;
      margin-bottom: 30px;
      font-weight: 700;
      text-align: center;
    }

    /* REPORT CARD */
    .report-card {
      border-radius: 16px;
      padding: 10px;
      box-shadow: inset 0 0 0 1px rgba(90, 100, 255, 0.15),
        0 8px 20px rgba(0, 0, 0, 0.08);
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 120px;
    }

    .report-card:hover {
      transform: translateY(-4px);
      color: #dceaf5;
      box-shadow: inset 0 0 0 1px rgba(90, 100, 255, 0.3),
        0 12px 28px rgba(0, 0, 0, 0.12);
    }

    /* BUTTON */
    .btn-report {
      width: 100%;
      height: 100%;
      padding: 12px;
      font-size: 16px;
      font-weight: 500;
      border-radius: 14px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: #fff;
      border: none;
      transition: all 0.35s ease;
      background: inherit;
    }

    .btn-report i {
      font-size: 26px;
      width: 50px;
      height: 50px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      box-shadow: 0 6px 14px rgba(0, 0, 0, 0.25);
      transition: all 0.35s ease;
    }

    .btn-report:hover {
      transform: translateY(-6px) scale(1.02);
      box-shadow: 0 14px 34px rgba(0, 0, 0, 0.18);
    }

    .btn-report:hover i {
      transform: scale(1.25) rotate(-6deg);
      filter: brightness(1.2);
      box-shadow: 0 0 18px rgba(0, 0, 0, 0.35),
        0 0 25px rgba(255, 255, 255, 0.25);
    }

    .btn-report span {
      display: block;
      margin-top: 4px;
      transition: all 0.3s ease;
    }

    .btn-report:hover span {
      letter-spacing: 1px;
      font-weight: 600;
      transform: translateY(-2px);
    }

    .icon-bg {
      background: white;
      color: #1e3c72;
    }

    .icon-bg:hover {
      color: white;
      background: #1e3c72;
    }

    .floor-text {
      display: inline;
      white-space: nowrap;
      text-align: center;
    }

    .floor-text .line0,
    .floor-text .line1 {
      display: inline;
    }

    @media (max-width: 576px) {
      .floor-text {
        display: inline-block;
        white-space: normal;
      }

      .floor-text .line0,
      .floor-text .line1 {
        display: block;
        font-size: 14px;
        line-height: 1.2;
      }
    }

    .back-btn {
      display: inline-block;
      margin-top: 20px;
      padding: 10px 18px;
      background: black;
      color: white;
      border: 2px solid black;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 600;
      transition: 0.25s ease;
    }

    .back-btn:hover {
      background: white;
      color: black;
    }
  </style>
</head>

<body>

  <div class="report-container">
    <div class="card">
      <h2 class="card-title text-center" style="color: #1e3c72;">Hourly Production Report</h2>

      <div class="row d-flex align-items-stretch">

        <!-- Sewing Summary -->
        <div class="col-12 col-md-4 mb-3 d-flex">
          <div class="report-card w-100" style="background: linear-gradient(125deg, #1e3c72, #2a5298);">
            <form method="POST" action="prod_sew_hourly_unit_summary.php" class="h-100 w-100">
              <button type="submit" class="btn btn-report">
                <i class="fa-solid fa-shirt icon-bg"></i>
                <span class="floor-text">
                  <span class="line0">Sewing</span>
                  <span class="line1">Summary</span>
                </span>
              </button>
            </form>
          </div>
        </div>

        <!-- PAD Summary -->
        <div class="col-12 col-md-4 mb-3 d-flex">
          <div class="report-card w-100" style="background: linear-gradient(125deg, #1e3c72, #2a5298);">
            <form method="POST" action="production_unit_hourly_summary.php" class="h-100 w-100">
              <button type="submit" class="btn btn-report">
                <i class="fa-solid fa-clipboard-list icon-bg"></i>
                <span class="floor-text">
                  <span class="line0">PAD</span>
                  <span class="line1">Summary</span>
                </span>
              </button>
            </form>
          </div>
        </div>

        <!-- Packing Summary -->
        <div class="col-12 col-md-4 mb-3 d-flex">
          <div class="report-card w-100" style="background: linear-gradient(125deg, #1e3c72, #2a5298);">
            <form method="POST" action="pack_unit_hourly_summary.php" class="h-100 w-100">
              <button type="submit" class="btn btn-report">
                <i class="fa-solid fa-box icon-bg"></i>
                <span class="floor-text">
                  <span class="line0">Packing</span>
                  <span class="line1">Summary</span>
                </span>
              </button>
            </form>
          </div>
        </div>

      </div>

      <!-- Back button -->
      <div class="text-center">
        <a href="report.php" class="back-btn">
          <i class="fa-solid fa-arrow-left"></i> Back to Report Page
        </a>
      </div>

    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>