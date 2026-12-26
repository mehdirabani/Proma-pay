<?php
    $editGuarantors = $contractGuarantors[(int) $contract['id']] ?? [];
    $contractItemRows = $contractItems[(int) $contract['id']] ?? [];
    $contractGuaranteeRows = $contractGuarantees[(int) $contract['id']] ?? [];
    $contractGuarantee = $contractGuaranteeRows[0] ?? [];
    $contractGuarantorPeopleRows = $contractGuarantorPeople[(int) $contract['id']] ?? [];
  ?>
  <div class="modal" id="edit-contract-<?= (int) $contract['id'] ?>">
    <div class="modal-content proma-modal-xl">
      <div class="modal-header"><h3>ویرایش قرارداد</h3><button class="icon-btn" type="button" data-close-modal>×</button></div>
      <form method="post" action="<?= e(url('contracts/update/' . $contract['id'])) ?>" data-contract-form data-contract-edit data-disable-on-submit>
        <div class="modal-body proma-contract-form">
          <?= csrf_field() ?>
          <?php if (!empty($editFromDetail)): ?><input type="hidden" name="return_to_detail" value="1"><?php endif; ?>
          <section class="proma-form-section">
            <div class="proma-section-title"><h4>اطلاعات قرارداد</h4><span><?= e($contract['contract_number']) ?></span></div>
            <div class="form-grid two">
              <label>مشتری<input value="<?= e($contract['customer_name']) ?>" readonly></label>
                <label>اپراتور پیگیری
                  <span class="proma-live-search" data-user-live-search data-search-url="<?= e(url('users/search', ['roles' => 'operator'])) ?>">
                    <input data-user-search-input autocomplete="off" value="<?= e($contract['operator_name'] ?? '') ?>" placeholder="جستجوی نام، موبایل یا واحد اپراتور">
                    <input type="hidden" name="assigned_operator_id" value="<?= (int) ($contract['assigned_operator_id'] ?? 0) ?>" data-user-id-input>
                    <span class="proma-live-results" data-user-search-results hidden></span>
                    <span class="proma-chip-row" data-user-chip></span>
                  </span>
                </label>
              <label>فروشنده
                <select name="seller_user_id">
                  <option value="<?= (int) ($contract['seller_user_id'] ?? 0) ?>">حفظ فروشندهٔ فعلی</option>
                  <?php foreach (($salesPeople ?? []) as $person): ?><option value="<?= (int) $person['id'] ?>"<?= (int) ($contract['seller_user_id'] ?? 0) === (int) $person['id'] ? ' selected' : '' ?>><?= e($person['full_name']) ?> (<?= e(role_label($person['role'])) ?>)</option><?php endforeach; ?>
                </select>
              </label>
            </div>
          </section>

          <section class="proma-form-section">
            <div class="proma-section-title"><h4>اطلاعات مالی</h4><span>تغییر شرایط مالی به‌صورت اصلاحیه ثبت می‌شود.</span></div>
            <input type="hidden" name="financial_edit" value="1">
            <div class="form-grid three">
              <label>مبلغ اصل قرارداد<input name="principal_amount" data-money inputmode="numeric" value="<?= e(money_grouped($contract['principal_amount'] ?? 0)) ?>" required></label>
              <label>مبلغ پیش‌پرداخت<input name="down_payment_amount" data-money inputmode="numeric" value="<?= e(money_grouped($contract['down_payment_amount'] ?? 0)) ?>" required></label>
              <div class="proma-live-card"><span>مانده قابل تقسیط</span><strong data-financed-balance><?= money_toman(max(0, normalize_money($contract['principal_amount']) - normalize_money($contract['down_payment_amount']))) ?></strong></div>
              <label>نرخ سود ماهانه<input name="monthly_interest_rate" type="number" min="0" step="0.0001" value="<?= e((string) ($contract['monthly_interest_rate'] ?? 0)) ?>" required></label>
              <label>تعداد اقساط<input name="months" type="number" min="1" max="240" value="<?= (int) ($contract['months'] ?? 1) ?>" required></label>
              <div>
                <span class="field-title">نوع سود</span>
                <div class="switch-options" data-exclusive>
                  <label><input type="checkbox" name="interest_type" value="simple" <?= $contract['interest_type'] === 'simple' ? 'checked' : '' ?>><span>ساده ماهانه</span></label>
                  <label><input type="checkbox" name="interest_type" value="compound" <?= $contract['interest_type'] === 'compound' ? 'checked' : '' ?>><span>مرکب روی مانده</span></label>
                </div>
              </div>
            </div>
            <div class="proma-inline-error" data-contract-error hidden></div>
          </section>
          <section class="proma-form-section">
            <div class="proma-section-title"><h4>زمان‌بندی اقساط</h4><span>تاریخ‌ها را به شمسی وارد کنید.</span></div>
            <div class="form-grid two">
              <label>تاریخ شروع<input name="start_date" value="<?= e(jdate($contract['start_date'])) ?>" required></label>
              <label>نخستین سررسید<input name="first_due_date" value="<?= e(jdate($contract['first_due_date'])) ?>" required></label>
            </div>
          </section>

          <section class="proma-form-section" data-repeater="items">
            <input type="hidden" name="items_present" value="1">
            <div class="proma-section-title">
              <h4>مشخصات کالای امانت</h4>
              <button class="btn small secondary" type="button" data-repeater-add>افزودن کالا</button>
            </div>
            <div class="proma-repeat-list" data-repeater-list>
              <?php foreach ($contractItemRows ?: [['product_model' => '', 'imei_1' => '', 'imei_2' => '', 'description' => '']] as $itemIndex => $item): ?>
                <div class="proma-repeat-row" data-repeater-row>
                  <div class="form-grid four">
                    <label>مدل کالا<input name="items[<?= (int) $itemIndex ?>][product_model]" value="<?= e($item['product_model'] ?? '') ?>"></label>
                    <label>IMEI 1<input name="items[<?= (int) $itemIndex ?>][imei_1]" value="<?= e($item['imei_1'] ?? '') ?>" dir="ltr"></label>
                    <label>IMEI 2<input name="items[<?= (int) $itemIndex ?>][imei_2]" value="<?= e($item['imei_2'] ?? '') ?>" dir="ltr"></label>
                    <label>توضیحات کالا<input name="items[<?= (int) $itemIndex ?>][description]" value="<?= e($item['description'] ?? '') ?>"></label>
                  </div>
                  <button class="icon-btn danger" type="button" data-repeater-remove title="حذف">×</button>
                </div>
              <?php endforeach; ?>
            </div>
            <template data-repeater-template>
              <div class="proma-repeat-row" data-repeater-row>
                <div class="form-grid four">
                  <label>مدل کالا<input name="items[__INDEX__][product_model]"></label>
                  <label>IMEI 1<input name="items[__INDEX__][imei_1]" dir="ltr"></label>
                  <label>IMEI 2<input name="items[__INDEX__][imei_2]" dir="ltr"></label>
                  <label>توضیحات کالا<input name="items[__INDEX__][description]"></label>
                </div>
                <button class="icon-btn danger" type="button" data-repeater-remove title="حذف">×</button>
              </div>
            </template>
          </section>

          <section class="proma-form-section">
            <div class="proma-section-title"><h4>شرایط ضمانت و پرداخت اقساط</h4></div>
            <?php if (count($contractGuaranteeRows) > 1): ?>
              <p>این قرارداد چند ضمانت ثبت‌شده دارد. سایر اطلاعات آن را می‌توانید جداگانه ذخیره کنید.</p>
            <?php else: ?>
            <div class="form-grid four">
              <label>نوع ضمانت
                <select name="guarantee[guarantee_type]" data-guarantee-type>
                  <?php foreach (['' => 'انتخاب کنید', 'چک' => 'چک', 'سفته' => 'سفته', 'چک و سفته' => 'چک و سفته', 'ضامن' => 'ضامن', 'سایر' => 'سایر'] as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= selected($contractGuarantee['guarantee_type'] ?? '', $value) ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>تعداد ضمانت<input name="guarantee[guarantee_count]" value="<?= e(to_persian_digits($contractGuarantee['guarantee_count'] ?? 1)) ?>" inputmode="numeric"></label>
              <label>مبلغ ضمانت<input name="guarantee[guarantee_amount]" value="<?= e(to_persian_digits($contractGuarantee['guarantee_amount'] ?? 0)) ?>" inputmode="numeric" data-money placeholder="تومان"></label>
              <label>شناسه / شماره سریال<input name="guarantee[guarantee_serial]" value="<?= e($contractGuarantee['guarantee_serial'] ?? '') ?>" dir="ltr"></label>
              <label data-guarantee-other<?= ($contractGuarantee['guarantee_type'] ?? '') === 'سایر' ? '' : ' hidden' ?>>توضیح نوع ضمانت<input name="guarantee[guarantee_type_other]"></label>
              <label class="full">توضیحات ضمانت<textarea name="guarantee[guarantee_description]"><?= e($contractGuarantee['guarantee_description'] ?? '') ?></textarea></label>
            </div>
            <?php endif; ?>
          </section>

          <section class="proma-form-section" data-repeater="guarantor_people">
            <input type="hidden" name="guarantor_people_present" value="1">
            <p class="proma-form-help">با ثبت ضامن جدید، حساب مشتری او هم ایجاد می‌شود. کد ملی و موبایل باید متعلق به یک نفر باشند.</p>
            <div class="proma-section-title">
              <h4>مشخصات ضامن‌ها</h4>
              <button class="btn small secondary" type="button" data-repeater-add>افزودن ضامن</button>
            </div>
            <div class="proma-repeat-list" data-repeater-list>
              <?php foreach ($contractGuarantorPeopleRows as $personIndex => $person): ?>
                <div class="proma-repeat-row" data-repeater-row>
                  <div class="form-grid four">
                    <label>نام و نام خانوادگی<input name="guarantor_people[<?= (int) $personIndex ?>][full_name]" value="<?= e($person['full_name'] ?? '') ?>"></label>
                    <label>نام پدر<input name="guarantor_people[<?= (int) $personIndex ?>][father_name]" value="<?= e($person['father_name'] ?? '') ?>"></label>
                    <label>شماره ملی<input name="guarantor_people[<?= (int) $personIndex ?>][national_id]" value="<?= e($person['national_id'] ?? '') ?>" inputmode="numeric"></label>
                    <label>شماره تماس<input name="guarantor_people[<?= (int) $personIndex ?>][mobile]" value="<?= e($person['mobile'] ?? '') ?>" inputmode="tel"></label>
                    <label>نسبت با مشتری<input name="guarantor_people[<?= (int) $personIndex ?>][relationship]" value="<?= e($person['relationship'] ?? '') ?>"></label>
                    <label class="full">آدرس<input name="guarantor_people[<?= (int) $personIndex ?>][address]" value="<?= e($person['address'] ?? '') ?>"></label>
                    <label class="full">توضیحات<input name="guarantor_people[<?= (int) $personIndex ?>][description]" value="<?= e($person['description'] ?? '') ?>"></label>
                  </div>
                  <button class="icon-btn danger" type="button" data-repeater-remove title="حذف">×</button>
                </div>
              <?php endforeach; ?>
            </div>
            <template data-repeater-template>
              <div class="proma-repeat-row" data-repeater-row>
                <div class="form-grid four">
                  <label>نام و نام خانوادگی<input name="guarantor_people[__INDEX__][full_name]"></label>
                  <label>نام پدر<input name="guarantor_people[__INDEX__][father_name]"></label>
                  <label>شماره ملی<input name="guarantor_people[__INDEX__][national_id]" inputmode="numeric"></label>
                  <label>شماره تماس<input name="guarantor_people[__INDEX__][mobile]" inputmode="tel"></label>
                  <label>نسبت با مشتری<input name="guarantor_people[__INDEX__][relationship]"></label>
                  <label class="full">آدرس<input name="guarantor_people[__INDEX__][address]"></label>
                  <label class="full">توضیحات<input name="guarantor_people[__INDEX__][description]"></label>
                </div>
                <button class="icon-btn danger" type="button" data-repeater-remove title="حذف">×</button>
              </div>
            </template>
          </section>

          <section class="proma-form-section">
            <input type="hidden" name="guarantors_present" value="1">
            <div class="proma-section-title"><h4>ضامنان</h4><span>مشتری اصلی نمی‌تواند ضامن خودش باشد.</span></div>
            <label class="full">جستجوی ضامن
              <span class="proma-live-search proma-guarantor-picker" data-guarantor-live-search data-search-url="<?= e(url('contracts/search-guarantors')) ?>">
                <input data-guarantor-search-input autocomplete="off" placeholder="نام، موبایل، کد ملی یا شماره مشتری را وارد کنید">
                <span class="proma-live-results" data-guarantor-search-results hidden></span>
                <span class="proma-chip-row" data-guarantor-chips>
                  <?php foreach ($editGuarantors as $guarantor): ?>
                    <span class="proma-chip" data-guarantor-chip data-guarantor-id="<?= (int) $guarantor['id'] ?>">
                      <?= e($guarantor['full_name']) ?>
                      <input type="hidden" name="guarantors[]" value="<?= (int) $guarantor['id'] ?>">
                      <button type="button" aria-label="حذف انتخاب">×</button>
                    </span>
                  <?php endforeach; ?>
                </span>
              </span>
            </label>
          </section>

          <section class="proma-form-section">
            <label class="full">یادداشت<textarea name="notes"><?= e($contract['notes']) ?></textarea></label>
            <label class="full">دلیل ویرایش<input name="change_reason" placeholder="اختیاری؛ مثلاً اصلاح اطلاعات کالا یا ضمانت"></label>
          </section>
        </div>
        <div class="modal-footer"><button class="btn" type="submit">ذخیره تغییرات</button><button class="btn secondary" type="button" data-close-modal>بستن</button></div>
      </form>
    </div>
  </div>
