<?php

use App\Http\Controllers\InvoiceAdminController;
use App\Http\Controllers\InvoiceWorkflowController;
use App\Http\Controllers\InvoiceWorkspaceController;
use App\Http\Controllers\SupplierInvoiceController;
use App\Http\Middleware\RequireInvoiceReviewer;
use App\Http\Middleware\RequireManager;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::prefix('invoice-review')->group(function () {

    Route::get   ('/supplier/orders/{order}/invoice',                        [SupplierInvoiceController::class, 'show']                         )->middleware('signed')->name('supplier.invoice.show');
    Route::post  ('/supplier/orders/{order}/invoice',                        [SupplierInvoiceController::class, 'store']                        )->middleware(['signed', 'throttle:10,1']);

    Route::middleware(['auth', RequireWorkspace::class.':invoice'])->group(function () {
        Route::get   ('/',                                                       [InvoiceWorkspaceController::class, 'dashboard']                   )->name('dashboard');
        Route::get   ('/invoices',                                               [InvoiceWorkspaceController::class, 'invoices']                    )->name('invoices');
        Route::get   ('/invoices/upload',                                        [InvoiceWorkspaceController::class, 'upload']                      )->middleware(RequireInvoiceReviewer::class)->name('invoices.upload');
        Route::post  ('/invoices',                                               [InvoiceWorkspaceController::class, 'storeInvoice']                )->middleware(RequireInvoiceReviewer::class);
        Route::get   ('/invoices/{invoice}',                                     [InvoiceWorkspaceController::class, 'review']                      )->name('invoices.show');
        Route::get   ('/invoices/{invoice}/pdf',                                 [InvoiceWorkspaceController::class, 'pdf']                         )->name('invoices.pdf');
        Route::post  ('/invoices/{invoice}/corrections',                         [InvoiceWorkspaceController::class, 'correct']                     )->middleware(RequireInvoiceReviewer::class)->name('invoices.correct');
        Route::post  ('/invoices/{invoice}/decision',                            [InvoiceWorkspaceController::class, 'decide']                      )->middleware(RequireInvoiceReviewer::class)->name('invoices.decide');
        Route::post  ('/invoices/{invoice}/supplier-correction',                 [InvoiceWorkflowController::class, 'draft']                        )->middleware(RequireInvoiceReviewer::class)->name('invoices.supplier.draft');
        Route::get   ('/invoices/{invoice}/supplier-correction/{correction}/pdf', [InvoiceWorkflowController::class, 'proposedPdf']                  )->name('invoices.supplier.pdf');
        Route::post  ('/invoices/{invoice}/supplier-correction/sent',            [InvoiceWorkflowController::class, 'recordSent']                   )->middleware(RequireInvoiceReviewer::class)->name('invoices.supplier.sent');
        Route::post  ('/invoices/{invoice}/supplier-replies/simulate',           [InvoiceWorkflowController::class, 'simulateReply']                )->middleware(RequireInvoiceReviewer::class)->name('invoices.replies.simulate');
        Route::post  ('/invoices/{invoice}/supplier-replies',                    [InvoiceWorkflowController::class, 'logReply']                     )->middleware(RequireInvoiceReviewer::class)->name('invoices.replies.store');
        Route::get   ('/invoices/{invoice}/supplier-replies/{reply}/pdf',        [InvoiceWorkflowController::class, 'replyPdf']                     )->whereNumber('reply')->name('invoices.replies.pdf');
        Route::post  ('/invoices/{invoice}/supplier-replies/{reply}/use',        [InvoiceWorkflowController::class, 'useReply']                     )->whereNumber('reply')->middleware(RequireInvoiceReviewer::class)->name('invoices.replies.use');
        Route::post  ('/invoices/{invoice}/revisions',                           [InvoiceWorkflowController::class, 'uploadRevision']               )->middleware(RequireInvoiceReviewer::class)->name('invoices.revisions.upload');
        Route::get   ('/invoices/{invoice}/revisions/{revision}/pdf',            [InvoiceWorkflowController::class, 'archivedPdf']                  )->name('invoices.revisions.pdf');
        Route::post  ('/invoices/{invoice}/request-payment',                     [InvoiceWorkflowController::class, 'requestPayment']               )->middleware(RequireInvoiceReviewer::class)->name('invoices.payment.request');

        Route::prefix('admin')->name('admin.')->middleware(RequireManager::class)->group(function () {
            Route::get   ('/',                                                       [InvoiceAdminController::class, 'dashboard']                       )->name('dashboard');
            Route::get   ('/suppliers',                                              [InvoiceAdminController::class, 'suppliers']                       )->name('suppliers');
            Route::post  ('/suppliers',                                              [InvoiceAdminController::class, 'storeSupplier']                   );
            Route::get   ('/suppliers/{supplier}',                                   [InvoiceAdminController::class, 'supplier']                        )->name('suppliers.show');
            Route::patch ('/suppliers/{supplier}',                                   [InvoiceAdminController::class, 'updateSupplier']                  )->name('suppliers.update');
            Route::get   ('/invoices/{invoice}/pay',                                 [InvoiceWorkflowController::class, 'confirmPayment']               )->name('payment.confirm');
            Route::post  ('/invoices/{invoice}/pay',                                 [InvoiceWorkflowController::class, 'simulatePayment']              )->name('payment.simulate');
            Route::post  ('/invoices/{invoice}/record-payment',                      [InvoiceWorkflowController::class, 'recordPayment']                )->name('payment.record');
            Route::post  ('/invoices/{invoice}/return-to-review',                    [InvoiceWorkflowController::class, 'returnToReview']               )->name('payment.return');
        });

        Route::get   ('/history',                                                [InvoiceWorkspaceController::class, 'history']                     )->name('history');
    });

});
