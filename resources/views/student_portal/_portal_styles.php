<style>
.sp { max-width: 1100px; margin: 0 auto; padding: 8px 0 24px; color: #1f2937; }
.sp h2 { margin: 0 0 4px; font-size: 1.6rem; color: #1b2a5c; }
.sp-lead { margin: 0 0 24px; color: #5b6475; }

.sp-card { background: #fff; border: 1px solid #e1e5ee; border-radius: 10px; margin-bottom: 20px; overflow: hidden; }
.sp-card__head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; padding: 16px 20px; border-bottom: 1px solid #e1e5ee; background: #f8f9fc; }
.sp-card__title { margin: 0; font-size: 1.05rem; font-weight: 700; color: #1b2a5c; }
.sp-card__sub { color: #5b6475; font-size: .9rem; }
.sp-card__body { padding: 20px; }

.sp-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px 24px; margin: 0 0 20px; }
.sp-facts dt { font-size: .85rem; color: #5b6475; margin-bottom: 2px; }
.sp-facts dd { margin: 0; font-weight: 600; }

.sp-sub { margin: 0 0 8px; font-size: .95rem; font-weight: 700; color: #1b2a5c; }
.sp-list { margin: 0; padding: 0; list-style: none; border-top: 1px solid #edf0f6; }
.sp-list li { padding: 10px 0; border-bottom: 1px solid #edf0f6; }

.sp-scroll { overflow-x: auto; }
.sp-table { width: 100%; border-collapse: collapse; font-size: .93rem; }
.sp-table th { background: #eef1f8; text-align: left; padding: 10px 12px; font-weight: 600; color: #1b2a5c; border-bottom: 1px solid #d6dcea; white-space: nowrap; }
.sp-table td { padding: 10px 12px; border-bottom: 1px solid #edf0f6; vertical-align: top; }
.sp-table tbody tr:nth-child(even) { background: #fafbfd; }
.sp-table tbody tr:last-child td { border-bottom: 0; }
.sp-table .sp-num { text-align: right; font-variant-numeric: tabular-nums; }
.sp-table .sp-mid { text-align: center; }
.sp-table .sp-nowrap { white-space: nowrap; }

.sp-summary { width: 100%; border-collapse: collapse; }
.sp-summary td { padding: 10px 0; border-bottom: 1px solid #edf0f6; }
.sp-summary td:last-child { text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; }
.sp-summary tr:last-child td { border-bottom: 0; }
.sp-summary .sp-total td { font-size: 1.05rem; color: #1b2a5c; }

.sp-badge { display: inline-block; padding: 3px 12px; border-radius: 999px; font-size: .82rem; font-weight: 600; background: #e8ebf2; color: #4b5565; }
.sp-badge--ok { background: #e3f3e8; color: #166534; }
.sp-badge--warn { background: #fdf0cf; color: #8a5a00; }
.sp-badge--bad { background: #fde6e6; color: #a61b1b; }

.sp-empty { background: #fff; border: 1px dashed #c9d0e0; border-radius: 10px; padding: 36px 24px; text-align: center; }
.sp-empty h3 { margin: 0 0 6px; font-size: 1.1rem; color: #1b2a5c; }
.sp-empty p { margin: 0; color: #5b6475; }

.sp-note { margin: 16px 0 0; color: #5b6475; font-size: .9rem; }
.sp-btn { display: inline-block; margin-top: 8px; padding: 9px 18px; border-radius: 6px; background: #1f3c88; color: #fff; text-decoration: none; font-weight: 600; }
.sp-btn:hover { background: #172d68; }
.sp-btn:focus-visible { outline: 3px solid #9db4f0; outline-offset: 2px; }

@media (max-width: 600px) {
    .sp-card__body { padding: 14px; }
    .sp h2 { font-size: 1.35rem; }
}
</style>
