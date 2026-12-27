<?php

// Public core HTTP actions. Health probes and plugin routes are dispatched separately.
return [
    'AiController' => ['index', 'analyze', 'confirm', 'delete', 'clear'],
    'AuthController' => ['login', 'mfa', 'register', 'forgotPassword', 'resetPassword', 'logout'],
    'BackupController' => [
        'data', 'original', 'create', 'restore', 'restoreStored', 'download', 'delete', 'deleteLogs',
    ],
    'CalendarController' => ['index', 'store', 'delete'],
    'ChatController' => [
        'index', 'send', 'fetch', 'markRead', 'attachment', 'approveAttachment', 'rejectAttachment',
    ],
    'CollectionsController' => [
        'index', 'timeline', 'runAutomation', 'completeTask', 'assignContract', 'followup', 'promiseAction',
        'performance',
    ],
    'ContractsController' => [
        'index', 'export', 'cancellationSummary', 'deletionPreview', 'duplicates', 'repairDuplicates',
        'store', 'update', 'bulkUpdate', 'show', 'changeInstallment', 'requestAdditionalInstallment',
        'requestAmendment', 'previewAmendment', 'approveAmendment', 'rejectAmendment', 'applyAmendment',
        'cancelAmendment', 'voidInstallment', 'approveLegalCost', 'reverseLegalCost', 'storeLegalLog',
        'updateLegalLog', 'deleteLegalLog', 'legalAttachment', 'referLegal', 'generateDocument',
        'saveDocument', 'publishDocumentVersion', 'finalizeDocumentVersion', 'paymentGroup',
        'bulkInstallmentAction', 'settlementQuote', 'printBlank', 'printPayments', 'printDocument',
        'printDocumentVersion', 'preview', 'searchCustomers', 'checkCustomerIdentity', 'checkIdentity',
        'searchGuarantors', 'search', 'booklet', 'delete', 'retire', 'cancel',
    ],
    'CronController' => ['outbox', 'calendarreminders', 'customerAutomations', 'collectionStages'],
    'CustomersController' => [
        'index', 'export', 'store', 'update', 'merge', 'archive', 'delete', 'restore', 'show', 'tab',
        'printPayments', 'identityDocument', 'medalStore', 'awardPoints', 'medalUpdate', 'medalDelete',
    ],
    'DashboardController' => ['index'],
    'FileManagerController' => [
        'index', 'upload', 'download', 'view', 'update', 'replace', 'relate', 'archive', 'restore', 'delete',
        'sync',
    ],
    'FinancialReconciliationController' => [
        'index', 'show', 'start', 'continueRun', 'export', 'review', 'note', 'assign', 'propose', 'decide',
        'applyProposal', 'verify', 'acceptException',
    ],
    'ImportsController' => ['index', 'upload', 'delete', 'preview', 'confirm'],
    'InstallmentsController' => [
        'quickPaymentLookup', 'index', 'export', 'panel', 'store', 'adjust', 'payment', 'previewPayment',
        'markPaid',
    ],
    'InstallPackageController' => ['create', 'download', 'delete'],
    'LawyerController' => ['index', 'export', 'create', 'update'],
    'LegalController' => [
        'index', 'referred', 'export', 'eligible', 'referralRequests', 'approveReferralRequest',
        'rejectReferralRequest', 'reopenArchived', 'create', 'costs', 'approveCost', 'reverseCost',
        'recordThirdPartyCostPayment', 'reverseThirdPartyCostPayment', 'lawyerPayments',
        'recordLawyerPayment', 'reverseLawyerPayment', 'markLawyerReimbursement', 'addLawyerAdjustment',
        'reverseLawyerAdjustment', 'show', 'storeAttachment', 'storeCost', 'storeProgress', 'update',
        'createDocument', 'confirmExternalDocument', 'delete',
    ],
    'LoyaltyController' => ['index', 'storeRule', 'toggleRule', 'storeTier', 'toggleTier'],
    'ManifestController' => ['index'],
    'MedalsController' => ['index', 'store', 'revoke', 'award', 'restore', 'toggle', 'synchronize'],
    'MerchantPortalController' => ['index'],
    'NotificationsController' => [
        'index', 'subscribe', 'unsubscribe', 'sendBroadcast', 'feed', 'read', 'open', 'archive', 'delete',
        'bulkDelete',
    ],
    'OperatorController' => ['index', 'call', 'referLegal'],
    'OverdueController' => [
        'index', 'export', 'discount', 'assignOperator', 'sendLawyer', 'followup', 'callLog',
    ],
    'PaymentsController' => [
        'index', 'export', 'zibal', 'gateway', 'zibalGroup', 'gatewayGroup', 'cardTransfer', 'receiptFile',
        'approveReceipt', 'rejectReceipt', 'correct', 'reconcileGatewayGroup', 'callback',
    ],
    'PluginsController' => [
        'index', 'upload', 'rescan', 'repair', 'clearStale', 'install', 'activate', 'deactivate', 'uninstall',
        'health', 'update', 'updatePackage', 'deleteFromHost',
    ],
    'PortalBannersController' => ['index', 'save', 'toggle', 'archive'],
    'PortalController' => ['index', 'contracts', 'installments', 'history', 'guaranteed'],
    'ProfileController' => [
        'index', 'mfa', 'update', 'changePassword', 'updateAvatar', 'uploadAvatar', 'removeAvatar',
        'avatarFile', 'uploadIdentity', 'identityFile', 'approve', 'reject', 'respond', 'identityApprove',
        'identityReject',
    ],
    'ProfileReviewsController' => ['index'],
    'ReviewController' => ['index'],
    'RiskController' => ['portfolio', 'portfolioDetail', 'portfolioExport', 'index', 'summary', 'profile'],
    'OriginationController' => ['index'],
    'ServiceRequestsController' => ['index', 'mine', 'queue', 'create', 'store', 'show', 'update'],
    'SettingsController' => [
        'index', 'update', 'contracts', 'saveContractDraft', 'saveContractHeader', 'saveContractNumbering',
        'publishContractTemplate', 'restoreContractTemplate', 'archiveContractTemplate',
        'deleteContractTemplate', 'resetContractTemplate', 'saveContractPrint', 'saveContractSellerSignature',
        'contractsPreview', 'rebuildContractDocuments', 'testEmail', 'testAi', 'resetData',
    ],
    'SystemHealthController' => ['index', 'report'],
    'TourController' => ['complete'],
    'UpdatesController' => ['index', 'upload', 'install', 'delete'],
    'UsersController' => ['index', 'store', 'update', 'delete', 'search', 'medalStore', 'medalDelete'],
];
