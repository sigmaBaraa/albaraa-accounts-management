# قواعد الحساب

كل المبالغ أعداد صحيحة موجبة بالريال اليمني. لا تستخدم الحسابات أرقامًا عشرية.

## أنواع العمليات

- `receipt`: استلام مبلغ من الأخ لأجل المشروع.
- `expense`: مصروف على المشروع، وقد يكون من أموال المشروع أو من مال المستخدم الشخصي.
- `reimbursement`: تعويض المستخدم عن مبلغ دفعه سابقًا من ماله الشخصي.

## المعادلات

```text
total_received = sum(receipt)
total_expenses = sum(expense)
project_funded_expenses = sum(expense where funding_source = project)
personal_funded_expenses = sum(expense where funding_source = personal)
total_reimbursements = sum(reimbursement)
personal_due = personal_funded_expenses - total_reimbursements
available_project_funds = total_received - project_funded_expenses - total_reimbursements
father_expenses = sum(expense where paid_by = father)
user_expenses = sum(expense where paid_by = user)
```

كل المعادلات تستبعد العمليات المحذوفة حذفًا ناعمًا.

## مثال إلزامي

```text
استلام من الأخ: 500,000
مصروف كهربائي دفعه الأب من المشروع: 100,000
مصروف سمنت دفعه المستخدم من المشروع: 50,000
مصروف بترول دفعه المستخدم من ماله الشخصي: 20,000
تعويض للمستخدم من أموال المشروع: 5,000
```

النتائج:

```text
total_received = 500,000
total_expenses = 170,000
project_funded_expenses = 150,000
personal_funded_expenses = 20,000
total_reimbursements = 5,000
personal_due = 15,000
available_project_funds = 345,000
father_expenses = 100,000
user_expenses = 70,000
```

## الحذف والاستعادة

الحذف الناعم يخرج العملية من جميع الإجماليات. الاستعادة تعيد تأثيرها فورًا. الحذف النهائي يزيلها بعد تأكيد المستخدم.

## العقود

دفعة العقد هي عملية مصروف واحدة مرتبطة بعقد. لا يتم تكرارها في إجمالي المصروفات. مدفوع العقد هو مجموع المصروفات النشطة المرتبطة به.

## الدفع الشخصي والتعويض

المصروف الشخصي يزيد إجمالي المصروفات ويزيد المستحق للمستخدم، لكنه لا يقلل المتبقي من الأموال المستلمة. التعويض لا يزيد المصروفات، ويقلل المستحق للمستخدم والمتبقي من الأموال المستلمة.

## الحالات غير المسموحة

- مصروف الأب من المال الشخصي.
- تعويض أكبر من المستحق للمستخدم.
- مبلغ صفر أو مبلغ سالب.
- عقد مرتبط بعملية غير مصروف.
- حفظ نتائج الذكاء الاصطناعي دون اعتماد المستخدم.
