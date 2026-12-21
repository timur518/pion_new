@once
    <style>
        .user-profile-panel {
            --profile-ink: #253044;
            --profile-muted: #566476;
            --profile-blue: #bcd5f0;
            --profile-pink: #e83365;
            --profile-red: #bd172e;
            --profile-soft: #f3f8fd;
            --profile-line: #e3ebf4;
            color: var(--profile-ink);
        }

        .dark .user-profile-panel {
            --profile-ink: #f1f5fa;
            --profile-muted: #bacadd;
            --profile-soft: #273443;
            --profile-line: #3c4b5c;
        }

        .user-profile-identity {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 1.25rem 2rem;
            border-inline-start: 3px solid var(--profile-pink);
            padding-inline-start: 1rem;
        }

        .user-profile-person {
            display: flex;
            flex: 1 1 16rem;
            min-width: 0;
            align-items: center;
            gap: .85rem;
        }

        .user-profile-avatar {
            display: grid;
            flex: 0 0 3rem;
            height: 3rem;
            place-items: center;
            border-radius: 1rem;
            background: var(--profile-blue);
            color: #233750;
            font-weight: 750;
        }

        .user-profile-name {
            overflow-wrap: anywhere;
            font-size: clamp(1.2rem, 3vw, 1.65rem);
            font-weight: 750;
            line-height: 1.2;
        }

        .user-profile-caption {
            margin-top: .25rem;
            color: var(--profile-muted);
            font-size: .85rem;
        }

        .user-profile-metrics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 8rem), 1fr));
            gap: .6rem;
            margin: 0;
        }

        .user-profile-identity .user-profile-metrics {
            flex: 1 1 17rem;
        }

        .user-profile-metric {
            min-width: 0;
            padding: .75rem .85rem;
            border: 1px solid var(--profile-line);
            border-radius: .75rem;
            background: var(--profile-soft);
        }

        .user-profile-metric--balance {
            border-color: var(--profile-blue);
            background: var(--profile-blue);
            color: #233750;
        }

        .user-profile-metric dt {
            font-size: .8rem;
            line-height: 1.4;
        }

        .user-profile-metric dd {
            margin: .25rem 0 0;
            font-size: 1.2rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            overflow-wrap: anywhere;
        }

        .user-profile-contacts {
            display: grid;
            gap: .65rem;
            margin: 0;
        }

        .user-profile-contacts > div {
            padding-bottom: .65rem;
            border-bottom: 1px solid var(--profile-line);
        }

        .user-profile-contacts > div:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }

        .user-profile-contacts dt {
            color: var(--profile-muted);
            font-size: .8rem;
        }

        .user-profile-contacts dd {
            margin: .15rem 0 0;
            font-weight: 550;
            overflow-wrap: anywhere;
        }

        .user-profile-contacts a:hover {
            text-decoration: underline;
        }

        .user-profile-message {
            margin-top: .75rem;
            padding: .65rem .8rem;
            border-inline-start: 3px solid var(--profile-pink);
            border-radius: .35rem;
            background: var(--profile-soft);
            font-size: .85rem;
        }

        .user-profile-message a {
            font-weight: 650;
            text-decoration: underline;
        }
    </style>
@endonce
