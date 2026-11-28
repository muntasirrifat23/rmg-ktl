<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>DHU Reports</title>
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome 6 (sharp clean icons) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(145deg, #dceaf5 0%, #e9f2f9 100%);
      font-family: 'Poppins', 'Segoe UI', system-ui, 'Inter', -apple-system, BlinkMacSystemFont, 'Roboto', sans-serif;
      position: relative;
      min-height: 100vh;
    }

    /* subtle pattern overlay */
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
      padding: 2rem 1.5rem;
      position: relative;
      z-index: 2;
    }

    /* main glassmorphic card */
    .card {
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(0px);
      border-radius: 32px;
      border: 1px solid rgba(255, 255, 255, 0.6);
      box-shadow: 0 25px 45px -12px rgba(0, 0, 0, 0.15), 0 4px 12px rgba(0, 0, 0, 0.05);
      padding: 2rem 2rem;
      transition: all 0.3s ease;
      max-width: 1100px;
      width: 100%;
    }

    .card:hover {
      box-shadow: 0 30px 55px -15px rgba(0, 0, 0, 0.2);
      border-color: rgba(255, 255, 255, 0.9);
    }

    /* elegant gradient title */
    .card-title {
      font-size: 2rem;
      font-weight: 800;
      background: linear-gradient(130deg, #1F2B48, #2D3A5E);
      background-clip: text;
      -webkit-background-clip: text;
      color: transparent;
      letter-spacing: -0.3px;
      margin-bottom: 2rem;
      text-align: center;
      position: relative;
      display: inline-block;
      width: 100%;
    }

    .card-title:after {
      content: '';
      display: block;
      width: 70px;
      height: 4px;
      background: linear-gradient(90deg, #3b82f6, #a855f7);
      border-radius: 4px;
      margin: 12px auto 0;
    }

    /* === MODERN REPORT CARDS (uniform height, 3-per-row ready) === */
    .report-card-item {
      border-radius: 28px;
      padding: 0.5rem;
      transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
      box-shadow: 0 12px 22px rgba(0, 0, 0, 0.12);
      cursor: pointer;
      height: 140px;
      display: flex;
      align-items: center;
      justify-content: center;
      border: none;
      width: 100%;
    }

    .report-card-item:hover {
      transform: translateY(-8px) scale(1.02);
      box-shadow: 0 26px 38px -14px rgba(0, 0, 0, 0.28);
    }

    /* full clickable button area inside the card */
    .btn-report-style {
      width: 100%;
      height: 100%;
      padding: 0.8rem;
      font-size: 1rem;
      font-weight: 600;
      border-radius: 1.8rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: white;
      border: none;
      background: inherit;
      transition: all 0.3s ease;
      letter-spacing: 0.3px;
      gap: 12px;
    }

    .btn-report-style i {
      font-size: 2.2rem;
      width: 60px;
      height: 60px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      background: white;
      color: #1a2a4f;
      backdrop-filter: blur(2px);
      box-shadow: 0 12px 18px -8px rgba(0, 0, 0, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.3);
      transition: all 0.35s ease;
    }

    .btn-report-style:hover i {
      transform: scale(1.2) rotate(2deg);
      color: white;
      background: #1a2a4f;
      box-shadow: 0 20px 25px -10px rgba(0, 0, 0, 0.4), 0 0 0 2px rgba(255, 255, 255, 0.5);
    }

    .btn-report-style span {
      display: block;
      font-weight: 600;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
      transition: all 0.25s;
    }

    .btn-report-style:hover span {
      letter-spacing: 0.8px;
      transform: translateY(-2px);
    }

    .floor-text span {
      font-size: 1rem;
      font-weight: 700;
    }

    /* responsive adjustments for mobile */
    @media (max-width: 576px) {
      .btn-report-style i {
        width: 48px;
        height: 48px;
        font-size: 1.8rem;
      }

      .floor-text span {
        font-size: 0.85rem;
      }

      .report-card-item {
        height: 120px;
      }

      .card-title {
        font-size: 1.7rem;
      }

      .card {
        padding: 1.5rem;
      }
    }

    /* back button styling */
    .back-btn {
      display: inline-block;
      margin-top: 20px;
      padding: 10px 22px;
      background: #0b2b3b;
      color: white;
      border-radius: 40px;
      text-decoration: none;
      font-weight: 600;
      transition: 0.25s ease;
      border: 1px solid rgba(255, 255, 255, 0.3);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
    }

    .back-btn:hover {
      background: #1a3a4e;
      color: white;
      transform: translateY(-3px);
      box-shadow: 0 12px 18px -8px rgba(0, 0, 0, 0.2);
    }

    /* ensures all columns in a row have equal heights */
    .row.align-items-stretch {
      align-items: stretch;
    }

    /* additional spacing for responsive grid */
    .g-4 {
      --bs-gutter-y: 1.5rem;
    }
  </style>
</head>

<body>

  <div class="report-container">
    <div class="card">
      <h2 class="card-title">
        <i class="fa-solid fa-chart-line"></i> DHU Report Selection
      </h2>

      <!-- 
        ? AUTO 3 CARDS PER ROW using Bootstrap row-cols system:
        - row-cols-1 : 1 card per row on mobile
        - row-cols-md-3 : exactly 3 cards per row on tablets & desktops
        - g-4 : generous gutters between cards
        - align-items-stretch : makes every card equal height within the same row
      -->
      <div class="row row-cols-1 row-cols-md-3 g-4 align-items-stretch">

        <!-- CARD 1 : Daily Line Wise DHU -->
        <div class="col d-flex">
          <div class="report-card-item w-100" style="background: linear-gradient(135deg, #0f2b4d, #2f5070);">
            <form method="POST" action="DHUDailyLine.php" class="h-100 w-100">
              <button type="submit" class="btn-report-style">
                <i class="fa-solid fa-chart-simple"></i>
                <span class="floor-text">
                  <span>Daily Line Wise DHU</span>
                </span>
              </button>
            </form>
          </div>
        </div>

        <!-- CARD 2 : Monthly Line Wise DHU -->
        <div class="col d-flex">
          <div class="report-card-item w-100" style="background: linear-gradient(135deg, #0f2b4d, #2f5070);">
            <form method="POST" action="DHUDailyLineMonthly.php" class="h-100 w-100">
              <button type="submit" class="btn-report-style">
                <i class="fa-solid fa-calendar-week"></i>
                <span class="floor-text">
                  <span>Monthly Line Wise DHU</span>
                </span>
              </button>
            </form>
          </div>
        </div>


        <!-- CARD 3 : DHU Comparison Summary (wraps to second row, still aligned to 3-col grid) -->
        <div class="col d-flex">
          <div class="report-card-item w-100" style="background: linear-gradient(135deg, #0f2b4d, #2f5070);">
            <form method="POST" action="dhuComparison.php" class="h-100 w-100">
              <button type="submit" class="btn-report-style">
                <i class="fa-solid fa-right-left"></i>
                <span class="floor-text">
                  <span>DHU Comparison Summary</span>
                </span>
              </button>
            </form>
          </div>
        </div>

        <!-- CARD 4 : DHU Monthly Summary (Yearly trend / monthly summary) -->
        <div class="col d-flex">
          <div class="report-card-item w-100" style="background: linear-gradient(135deg, #0f2b4d, #2f5070);">
            <form method="POST" action="DHUDailyLineYearly.php" class="h-100 w-100">
              <button type="submit" class="btn-report-style">
                <i class="fa-solid fa-chart-line"></i>
                <span class="floor-text">
                  <span>DHU Monthly Summary</span>
                </span>
              </button>
            </form>
          </div>
        </div>

        <!-- CARD 5 : DHU Line Wise Summary (Yearly trend / monthly summary) -->
        <div class="col d-flex">
          <div class="report-card-item w-100" style="background: linear-gradient(135deg, #0f2b4d, #2f5070);">
            <form method="POST" action="DHUDailyLineWise.php" class="h-100 w-100">
              <button type="submit" class="btn-report-style">
                <i class="fa-solid fa-grip-lines-vertical"></i>
                <span class="floor-text">
                  <span>DHU Line Wise Summary</span>
                </span>
              </button>
            </form>
          </div>
        </div>

          <!-- CARD 6 : DHU Line Wise Summary (Yearly trend / monthly summary) -->
          <div class="col d-flex">
            <div class="report-card-item w-100" style="background: linear-gradient(135deg, #0f2b4d, #2f5070);">
              <form method="POST" action="DHUDaily_Hourly.php" class="h-100 w-100">
                <button type="submit" class="btn-report-style">
                  <i class="fa-solid fa-clock"></i>
                  <span class="floor-text">
                    <span>Hourly DHU Summary</span>
                  </span>
                </button>
              </form>
            </div>
          </div>


      </div> <!-- end responsive row-cols grid -->

      <div class="text-center mt-5">
        <a href="report.php" class="back-btn">
          <i class="fa-solid fa-arrow-left"></i> Back to Report Page
        </a>
      </div>
    </div> <!-- end main card -->
  </div> <!-- end container -->

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>