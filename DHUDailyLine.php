<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Daily DHU Reports</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome 6 -->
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

    /* === MAIN CARD (light glass, adapted to new bg) === */
    .card {
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(0px);
      border-radius: 32px;
      border: 1px solid rgba(255, 255, 255, 0.6);
      box-shadow: 0 25px 45px -12px rgba(0, 0, 0, 0.15), 0 4px 12px rgba(0, 0, 0, 0.05);
      padding: 2rem 2rem;
      transition: all 0.3s ease;
      max-width: 880px;
      width: 100%;
    }

    .card:hover {
      box-shadow: 0 30px 55px -15px rgba(0, 0, 0, 0.2);
      border-color: rgba(255, 255, 255, 0.9);
    }

    /* Title gradient (warm accent to pop against cool bg) */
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

    /* === REPORT CARDS (teal & indigo – no orange) === */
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
    }

    .report-card-item:hover {
      transform: translateY(-8px) scale(1.02);
      box-shadow: 0 26px 38px -14px rgba(0, 0, 0, 0.28);
    }

    .btn-report-style {
      width: 100%;
      height: 100%;
      padding: 0.8rem;
      font-size: 1.1rem;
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
      background: rgba(0, 0, 0, 0.2);
      backdrop-filter: blur(2px);
      box-shadow: 0 12px 18px -8px rgba(0, 0, 0, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.3);
      transition: all 0.35s ease;
      color: white;
    }

    .btn-report-style:hover i {
      transform: scale(1.2) rotate(2deg);
      background: rgba(0, 0, 0, 0.3);
      box-shadow: 0 20px 25px -10px rgba(0, 0, 0, 0.4), 0 0 0 2px rgba(255, 255, 255, 0.5);
    }

    .btn-report-style span {
      display: block;
      font-weight: 600;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
      transition: all 0.25s;
    }

    .btn-report-style:hover span {
      letter-spacing: 1.2px;
      transform: translateY(-2px);
    }

    .floor-text span {
      font-size: 1rem;
      font-weight: 700;
    }

    @media (max-width: 576px) {
      .btn-report-style i {
        width: 48px;
        height: 48px;
        font-size: 1.8rem;
      }

      .floor-text span {
        font-size: 0.9rem;
      }

      .report-card-item {
        height: 120px;
      }

      .card-title {
        font-size: 1.7rem;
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

    .row {
      margin-top: 0.5rem;
    }

    @media (max-width: 768px) {
      .card {
        padding: 1.5rem;
      }
    }
  </style>
</head>

<body>

  <div class="report-container">
    <div class="card">
      <h2 class="card-title">
        <i class="fa-solid fa-chart-line"></i> Daily Line Wise DHU Report
      </h2>

      <div class="row d-flex align-items-stretch justify-content-center g-4">

        <div class="col-12 col-md-6 d-flex">
          <!-- 7 PM (RED) -->
          <div class="report-card-item w-100" style="background: linear-gradient(135deg, #1b4332, #52b788);">
            <form method="POST" action="DHUDailyLine7PM.php" class="h-100 w-100">
              <button type="submit" class="btn-report-style">
                <i class="fa-solid fa-clock"></i>
                <span class="floor-text">
                  <span>Daily Line DHU (7 PM)</span>
                </span>
              </button>
            </form>
          </div>
        </div>

        <div class="col-12 col-md-6 d-flex">
          <!-- ALL (PURPLE) -->
          <div class="report-card-item w-100" style="background: linear-gradient(135deg, #1b4332, #52b788);">
            <form method="POST" action="DHUDailyLineAll.php" class="h-100 w-100">
              <button type="submit" class="btn-report-style">
                <i class="fa-solid fa-table"></i>
                <span class="floor-text">
                  <span>Daily Line DHU (All)</span>
                </span>
              </button>
            </form>
          </div>
        </div>

      </div>

      <div class="text-center mt-4">
        <a href="report_dhu.php" class="back-btn">
          <i class="fa-solid fa-arrow-left"></i> Back to Report DHU
        </a>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>