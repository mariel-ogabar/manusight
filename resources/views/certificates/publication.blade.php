<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate of Publication - {{ $manuscript->reference_no }}</title>
    <style>
        @page {
            size: landscape;
            margin: 0;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
            -webkit-print-color-adjust: exact;
            background-color: #f3f4f6;
        }
        .certificate-container {
            position: relative;
            width: 1122px;
            height: 794px;
            background-image: url("{{ asset('images/certificate-bg.png') }}");
            background-size: 100% 100%;
            background-repeat: no-repeat;
            margin: 20px auto;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            box-sizing: border-box;
            padding-top: 90px;
        }
        
        /* CENTER ALIGNED BLOCKS */
        .center-block {
            text-align: center;
            padding: 0 100px;
        }
        .cert-title-1 {
            font-size: 52px;
            font-weight: bold;
            color: #11244E;
            letter-spacing: 3px;
            margin: 0;
            line-height: 1.1;
        }
        .cert-title-2 {
            font-size: 34px;
            font-weight: bold;
            color: #11244E;
            margin: 0 0 20px 0;
            letter-spacing: 2px;
        }
        .presented-to {
            font-size: 20px;
            color: #9a3412;
            font-style: italic;
            margin-bottom: 15px;
        }
        .authors {
            font-size: 32px;
            font-weight: bold;
            font-style: italic;
            color: #000;
            margin-bottom: 15px;
            line-height: 1.2;
        }
        .for-having {
            font-size: 18px;
            color: #444;
            margin-bottom: 15px;
            font-style: italic;
        }
        .journal-name {
            font-size: 24px;
            font-weight: bold;
            font-style: italic;
            color: #15803d;
            margin-bottom: 25px;
        }

        /* METADATA BLOCKS & JOURNAL COVER (FLEX) */
        .metadata-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-left: 120px;
            margin-right: 120px;
        }
        .metadata-block {
            text-align: left;
            font-size: 16px;
            color: #000;
            line-height: 1.5;
            flex: 1;
        }
        .journal-cover-wrapper {
            margin-left: 40px;
            padding-right: 20px;
        }
        .journal-cover-img {
            max-width: 130px;
            height: auto;
            border: 2px solid #ccc;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .meta-row {
            margin-bottom: 4px;
        }
        .meta-label {
            color: #9a3412;
            font-weight: bold;
            display: inline-block;
            width: 200px;
        }
        .meta-value {
            font-weight: bold;
        }

        /* RESEARCH TITLE */
        .research-title-label {
            color: #9a3412;
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 5px;
        }
        .research-title-text {
            font-size: 18px;
            font-weight: bold;
            margin-left: 30px;
            margin-bottom: 15px;
            line-height: 1.3;
            font-style: italic;
        }

        /* DATES & SIGNATURE */
        .given-this {
            text-align: center;
            font-size: 18px;
            font-style: italic;
            font-weight: bold;
            color: #222;
            margin-top: 35px; /* ITINAAS: Lumapit sa metadata block */
        }
        
        .signature-block {
            position: absolute;
            bottom: 50px;
            right: 120px;
            text-align: center;
            width: 300px;
        }
        .signature-line {
            border-bottom: 1px solid #000;
            height: 40px;
            margin-bottom: 5px;
        }
        .president-name {
            font-size: 20px;
            font-weight: bold;
            color: #9a3412;
            margin-bottom: 2px;
        }
        .president-title {
            font-size: 15px;
            color: #000;
        }
        .tagline {
            font-size: 9px;
            letter-spacing: 1px;
            margin-top: 10px;
            color: #555;
            text-transform: uppercase;
        }

        /* PRINT BUTTON */
        .print-btn {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background-color: #11244E;
            color: #ffffff;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.15);
        }
        @media print {
            body { background: none; }
            .certificate-container { margin: 0; box-shadow: none; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
    <div class="certificate-container">
        
        <div class="center-block">
            <!-- Headers -->
            <h1 class="cert-title-1">CERTIFICATE</h1>
            <h2 class="cert-title-2">OF PUBLICATION</h2>
            
            <div class="presented-to">is proudly presented to</div>
            
            <!-- Authors List -->
            <div class="authors">
                {{ $primaryAuthor->name ?? ($primaryAuthor->first_name . ' ' . $primaryAuthor->last_name) }}<br>
                @if($coAuthors && $coAuthors->count())
                    @foreach($coAuthors as $index => $author)
                        {{ $author->name }}@if(!$loop->last)<br>@endif
                    @endforeach
                @endif
            </div>

            <div class="for-having">
                for having successfully published a research article in the Journal entitled:
            </div>

            <!-- Journal Info (Green Text) -->
            <div class="journal-name">
                {{ $manuscript->journal->title ?? 'Academic Research Journal' }} Vol. {{ $manuscript->volume ?? '1' }} Issue No. {{ $manuscript->issue_number ?? '1' }}
            </div>
        </div>

        <div class="metadata-wrapper">
            <div class="metadata-block">
                <!-- Labels & Values -->
                <div class="meta-row">
                    <span class="meta-label">DOI:</span> 
                    <span class="meta-value">{{ $manuscript->doi ?? 'N/A' }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">ISSN:</span> 
                    <span class="meta-value">{{ $manuscript->journal->print_issn ?? 'XXXX-XXXX' }} (Print) & {{ $manuscript->journal->online_issn ?? 'XXXX-XXXX' }} (Online)</span>
                </div>
                
                <!-- Research Title -->
                <div class="research-title-label">Title of Research:</div>
                <div class="research-title-text">
                    "{{ $manuscript->title }}"
                </div>

                <!-- Dates -->
                <div class="meta-row">
                    <span class="meta-label">Date Submitted:</span> 
                    <span class="meta-value">{{ $manuscript->created_at->format('F j, Y') }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Date of Publication:</span> 
                    <span class="meta-value">{{ $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('F j, Y') : now()->format('F j, Y') }}</span>
                </div>
            </div>

            <!-- Journal Cover Image -->
            @if($manuscript->journal && $manuscript->journal->cover_image_path)
            <div class="journal-cover-wrapper">
                <img src="{{ Storage::url($manuscript->journal->cover_image_path) }}" alt="Journal Cover" class="journal-cover-img">
            </div>
            @endif
        </div>

        <!-- Date Given -->
        @php
            $publishDate = $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at) : now();
        @endphp
        <div class="given-this">
            Given this {{ $publishDate->format('jS') }} day of {{ $publishDate->format('F Y') }}.
        </div>

    </div>

    <!-- PRINT BUTTON -->
    <button class="print-btn" onclick="window.print()">Print / Download PDF</button>
</body>
</html>