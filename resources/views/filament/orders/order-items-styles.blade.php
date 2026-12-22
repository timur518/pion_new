<style>
    @media (max-width: 767px) {
        .order-items-table {
            min-width: 0;
        }

        .order-items-table > table {
            display: block;
            background: transparent;
            box-shadow: none;
        }

        .order-items-table > table > thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
        }

        .order-items-table > table > tbody {
            display: grid;
            gap: 12px;
        }

        .order-items-table > table > tbody > tr {
            display: grid;
            grid-template-columns: 52px minmax(0, 1fr) minmax(0, 1fr);
            grid-template-areas:
                "photo product product"
                "photo id id"
                "quantity quantity unit"
                "subtotal subtotal subtotal"
                "total total total";
            gap: 8px 12px;
            padding: 12px;
            border: 1px solid color-mix(in srgb, currentColor 14%, transparent);
            border-radius: 12px;
        }

        .order-items-table > table > tbody > tr > td {
            display: block;
            min-width: 0;
            padding: 0;
            overflow-wrap: anywhere;
        }

        .order-items-table td:nth-child(1) { grid-area: id; }
        .order-items-table td:nth-child(2) { grid-area: photo; align-self: center; }
        .order-items-table td:nth-child(3) { grid-area: product; }
        .order-items-table td:nth-child(4) { grid-area: quantity; }
        .order-items-table td:nth-child(5) { grid-area: unit; }
        .order-items-table td:nth-child(6) { grid-area: subtotal; }
        .order-items-table td:nth-child(7) { grid-area: total; }

        .order-items-table td:nth-child(2) .fi-in-entry-label,
        .order-items-table td:nth-child(3) .fi-in-entry-label {
            display: none;
        }

        .order-items-table td:nth-child(1) .fi-in-entry {
            gap: 2px;
        }

        .order-items-table td:nth-child(3) .fi-in-text {
            font-weight: 600;
        }

        .order-items-table td:nth-child(7) {
            padding: 8px 10px;
            border-radius: 8px;
            background: color-mix(in srgb, var(--brand-blue) 30%, transparent);
        }

        .order-items-table td:nth-child(7) .fi-in-text {
            font-weight: 700;
        }
    }
</style>
