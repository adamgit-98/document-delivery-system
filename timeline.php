<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Timeline</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .timeline-container {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin-top: 50px;
            overflow-x: auto;
            padding: 20px 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f8f9fa;
        }

        .timeline-step {
            text-align: center;
            flex-shrink: 0;
            width: 150px;
            margin-right: 20px;
            position: relative;
        }

        .timeline-step .icon {
            width: 40px;
            height: 40px;
            margin: 0 auto 10px;
            border-radius: 50%;
            background: #0d6efd;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .timeline-step .line {
            position: absolute;
            top: 20px;
            left: 100%;
            height: 2px;
            width: 20px;
            background: #0d6efd;
        }

        .timeline-step:last-child .line {
            display: none;
        }

        .fade-in {
            opacity: 0;
            transition: opacity 1s ease-in;
        }

        .fade-in.active {
            opacity: 1;
        }

        .bg-delivered {
            background-color: #a3e635 !important; /* Soft green */
            color: #fff !important;
        }
    </style>
</head>

<body>
    <div class="container mt-5">
        <h1 class="text-center mb-5">Document Tracking</h1>
        <form id="documentForm" class="text-center mb-4">
            <div class="input-group">
                <input type="text" id="ean13Barcode" class="form-control" placeholder="Enter EAN-13 Barcode" required>
                <button type="submit" class="btn btn-primary">Show Tracking</button>
            </div>
        </form>
        <div id="timeline" class="timeline-container"></div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const form = document.getElementById('documentForm');
        const timeline = document.getElementById('timeline');

        // Function to create a timeline step
        function createTimelineStep(position, location, time) {
            const step = document.createElement('div');
            step.className = 'timeline-step fade-in';

            step.innerHTML = `
                <div class="icon">${position.charAt(0)}</div>
                <h5>${position}</h5>
                <p><strong>Location:</strong> ${location}</p>
                <small>${new Date(time).toLocaleString()}</small>
                <div class="line"></div>
            `;

            return step;
        }

        // Function to create the sent step
        function createSentStep(name, location, timestamp) {
            const step = document.createElement('div');
            step.className = 'timeline-step fade-in';

            step.innerHTML = `
                <div class="icon bg-primary">S</div>
                <!--<h5>Sent</h5> -->
                <p><strong>Sent By:</strong> ${name}</p>
                <p><strong>From:</strong> ${location}</p>
                <small>${new Date(timestamp).toLocaleString()}</small>
                <div class="line"></div>
            `;

            return step;
        }

        // Function to create the delivered step
        function createDeliveredStep(name, location, timestamp) {
            const step = document.createElement('div');
            step.className = 'timeline-step fade-in';

            step.innerHTML = `
                <div class="icon bg-delivered">✔</div>
                <!--<h5>Delivered</h5>-->
                <p><strong>Received by:</strong> ${name}</p>
                <p><strong>Location:</strong> ${location}</p>
                <small>${new Date(timestamp).toLocaleString()}</small>
            `;

            return step;
        }

        // Function to fetch and display timeline
        async function fetchTimeline(ean13Barcode) {
            timeline.innerHTML = ''; // Clear previous timeline
            const response = await fetch(`get_timeline.php?ean13=${ean13Barcode}`);
            const data = await response.json();

            if (data.error) {
                timeline.innerHTML = `<div class="text-danger">${data.error}</div>`;
                return;
            }

            const { sender, trackingData, status, recipient } = data;

            const sentStep = createSentStep(sender.name, sender.location, sender.timestamp);
            timeline.appendChild(sentStep);

            // Add fade-in effect for sent step
            setTimeout(() => {
                sentStep.classList.add('active');
            }, 500);

            trackingData.forEach((item, index) => {
                const step = createTimelineStep(item.CurrentPosition, item.CurrentLocation, item.Timestamp);
                timeline.appendChild(step);

                // Add fade-in effect
                setTimeout(() => {
                    step.classList.add('active');
                }, (index + 1) * 500);
            });

            if (status === 'Delivered' && recipient) {
                const deliveredStep = createDeliveredStep(recipient.name, recipient.location, recipient.timestamp);
                timeline.appendChild(deliveredStep);

                setTimeout(() => {
                    deliveredStep.classList.add('active');
                }, (trackingData.length + 1) * 500);
            }
        }

        // Handle form submission
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const ean13Barcode = document.getElementById('ean13Barcode').value.trim();
            if (ean13Barcode) {
                fetchTimeline(ean13Barcode);
            }
        });
    </script>
</body>

</html>
