# Model inputs (25)
| Field | Label | Type / allowed values |
|---|---|---|
| `loan_limit` | Loan limit | category: `cf`, `ncf` |
| `Gender` | Gender | category: `Female`, `Joint`, `Male`, `Sex Not Available` |
| `approv_in_adv` | Pre-approved | category: `nopre`, `pre` |
| `loan_type` | Loan type | category: `type1`, `type2`, `type3` |
| `loan_purpose` | Loan purpose | category: `p1`, `p2`, `p3`, `p4` |
| `Credit_Worthiness` | Credit worthiness | category: `l1`, `l2` |
| `open_credit` | Other open credit | category: `nopc`, `opc` |
| `business_or_commercial` | Business / commercial use | category: `b/c`, `nob/c` |
| `loan_amount` | Loan amount ($) | number, 16500 to 3.5765e+06 |
| `term` | Term (months) | number, 96 to 360 |
| `Neg_ammortization` | Negative amortization | category: `neg_amm`, `not_neg` |
| `interest_only` | Interest-only | category: `int_only`, `not_int` |
| `lump_sum_payment` | Balloon (lump-sum) payment | category: `lpsm`, `not_lpsm` |
| `property_value` | Property value ($) | number, 8000 to 1.6508e+07 |
| `occupancy_type` | Occupancy | category: `ir`, `pr`, `sr` |
| `total_units` | Housing units | category: `1U`, `2U`, `3U`, `4U` |
| `income` | Monthly income ($) | number, 0 to 578580 |
| `credit_type` | Credit bureau | category: `CIB`, `CRIF`, `EQUI`, `EXP` |
| `Credit_Score` | Credit score | number, 500 to 900 |
| `co-applicant_credit_type` | Co-applicant bureau | category: `CIB`, `EXP` |
| `age` | Age group | category: `25-34`, `35-44`, `45-54`, `55-64`, `65-74`, `<25`, `>74` |
| `submission_of_application` | Application channel | category: `not_inst`, `to_inst` |
| `LTV` | Loan-to-value ratio (%) | number, 0.967478 to 7831.25 |
| `Region` | Region | category: `North`, `North-East`, `central`, `south` |
| `dtir1` | Debt-to-income ratio (%) | number, 5 to 61 |
