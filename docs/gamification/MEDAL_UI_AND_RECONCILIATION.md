# Medal UI and Reconciliation

Medal definitions declare permanent or reversible behavior plus revocation and reactivation policies. The no-overdue medal is reversible, automatically revoked when its condition fails and restored when eligibility returns.

Award, revoke and restore operations use one award row and append immutable history. Reconciliation can target one customer or a bounded active-customer batch. The admin UI uses aligned cards, structured modal sections and accessible color controls.

On-time and early installments are counted only after full settlement of an installment on a non-cancelled contract. Evaluation prefers the financial engine's effective settlement date. Older data falls back to the stored last-payment date or the last valid payment date. Corrected payments and legal-cost payments cannot establish eligibility. Reconciliation continues to apply the definition's existing permanence and revocation policy.
