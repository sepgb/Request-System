<div class="modal-overlay" id="requestDetailsOverlay" hidden>
    <div class="request-details-box" role="dialog" aria-modal="true" aria-labelledby="requestDetailsTitle">
        <div class="request-details-header">
            <span class="request-details-eyebrow">Request Details</span>
            <h3 id="requestDetailsTitle"></h3>
            <button type="button" class="request-details-x" id="requestDetailsClose" aria-label="Close">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        <div class="request-details-list">
            <div class="request-details-row">
                <span class="request-details-label">Date Requested</span>
                <span class="request-details-value" id="rdDateRequested"></span>
            </div>
            <div class="request-details-row">
                <span class="request-details-label">Student No.</span>
                <span class="request-details-value" id="rdStudentNo"></span>
            </div>
            <div class="request-details-row">
                <span class="request-details-label">Name</span>
                <span class="request-details-value" id="rdName"></span>
            </div>
            <div class="request-details-row">
                <span class="request-details-label">Document</span>
                <span class="request-details-value" id="rdDocument"></span>
            </div>
            <div class="request-details-row">
                <span class="request-details-label">Year Level</span>
                <span class="request-details-value" id="rdYearLevel"></span>
            </div>
            <div class="request-details-row">
                <span class="request-details-label">Semester</span>
                <span class="request-details-value" id="rdSemester"></span>
            </div>
            <div class="request-details-row" id="rdPurposeRow">
                <span class="request-details-label">Purpose</span>
                <span class="request-details-value" id="rdPurpose"></span>
            </div>
            <div class="request-details-row">
                <span class="request-details-label">Claim Date</span>
                <span class="request-details-value" id="rdClaimDate"></span>
            </div>
            <div class="request-details-row">
                <span class="request-details-label">Status</span>
                <span class="request-details-value" id="rdStatus"></span>
            </div>
        </div>

        <div class="modal-actions">
            <button type="button" class="btn-modal btn-modal-danger" id="rdDelete" hidden>Delete request</button>
            <button type="button" class="btn-modal btn-modal-confirm" id="rdMarkClaimed" hidden>Mark as claimed</button>
        </div>

    </div>
</div>