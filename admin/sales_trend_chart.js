const trendCanvas = document.getElementById("sales-trend-chart");
const series = JSON.parse(trendCanvas.dataset.series);
const chart = trendCanvas.getContext("2d");

function drawTrend() {
    const width = trendCanvas.clientWidth;
    const height = trendCanvas.clientHeight;
    const density = window.devicePixelRatio || 1;
    trendCanvas.width = width * density;
    trendCanvas.height = height * density;
    chart.scale(density, density);

    const fitted = series.fitted.filter(value => value !== null);
    const minimum = Math.min(0, ...series.sales, ...fitted);
    const maximum = Math.max(1, ...series.sales, ...fitted, series.forecast ?? 0);
    const numberFormat = new Intl.NumberFormat("en", { notation: "compact", maximumFractionDigits: 1 });
    const dateFormat = new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short", timeZone: "UTC" });
    chart.font = "11px Arial";
    const left = Math.max(45, chart.measureText(numberFormat.format(maximum)).width + 12);
    const right = width - 25;
    const top = 14;
    const bottom = height - 30;
    const lastIndex = series.labels.length - 1;
    const x = index => lastIndex === 0 ? (left + right) / 2 : left + index * (right - left) / lastIndex;
    const y = value => bottom - (value - minimum) * (bottom - top) / (maximum - minimum);

    chart.textAlign = "right";
    chart.fillStyle = "#45566b";
    chart.strokeStyle = "#e3e8ee";
    for (let row = 0; row <= 4; row++) {
        const value = minimum + (maximum - minimum) * row / 4;
        chart.beginPath();
        chart.moveTo(left, y(value));
        chart.lineTo(right, y(value));
        chart.stroke();
        if (maximum > 1 || row === 0) {
            chart.fillText(numberFormat.format(value), left - 6, y(value) + 4);
        }
    }

    chart.textAlign = "center";
    const intervals = Math.min(lastIndex, Math.max(1, Math.floor((right - left) / 58)));
    for (let tick = 0; tick <= intervals; tick++) {
        const index = intervals === 0 ? 0 : Math.round(tick * lastIndex / intervals);
        chart.fillText(dateFormat.format(new Date(series.labels[index])), x(index), bottom + 18);
    }

    drawLine(series.sales, "#245789");
    if (fitted.length) {
        const first = series.fitted.findIndex(value => value !== null);
        const fittedDays = fitted.slice(0, -1);
        drawLine(fittedDays, "#b64a12", first);
        chart.setLineDash([5, 4]);
        drawLine([fittedDays.at(-1), fitted.at(-1), series.forecast], "#b64a12", series.fitted.length - 2);
        chart.setLineDash([]);
    }

    chart.fillStyle = "#245789";
    series.sales.forEach((value, index) => {
        if (value !== 0 || series.sales.length === 1) {
            chart.beginPath();
            chart.arc(x(index), y(value), 3, 0, 2 * Math.PI);
            chart.fill();
        }
    });

    function drawLine(values, color, offset = 0) {
        chart.strokeStyle = color;
        chart.lineWidth = 2;
        chart.beginPath();
        chart.moveTo(x(offset), y(values[0]));
        values.slice(1).forEach((value, index) => {
            chart.lineTo(x(offset + index + 1), y(value));
        });
        chart.stroke();
    }
}

drawTrend();
new ResizeObserver(drawTrend).observe(trendCanvas);
