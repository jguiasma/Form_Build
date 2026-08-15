import React from 'react';
import type { FormField } from '../../types/form-builder.types';

interface Props {
  field: FormField;
  fields: FormField[];
  updateField: (id: string | number, updates: Partial<FormField>) => void;
}

const OPERATORS = [
  { value: 'equals', label: 'Equals' },
  { value: 'not_equals', label: 'Not equals' },
  { value: 'contains', label: 'Contains' },
  { value: 'greater_than', label: 'Greater than' },
  { value: 'less_than', label: 'Less than' },
  { value: 'is_empty', label: 'Is empty' },
  { value: 'is_not_empty', label: 'Is not empty' },
];

const ConditionalValidationProperties: React.FC<Props> = ({ field, fields, updateField }) => {
  const rules = field.validation_rules || {};
  const conditionalRule = rules.conditional_validation || {};
  const availableFields = fields.filter((item) =>
    item.id !== field.id &&
    !['button', 'submit', 'divider', 'file'].includes(item.type)
  );

  const updateConditionalRule = (updates: Record<string, any>) => {
    if (!field.id) return;

    updateField(field.id, {
      validation_rules: {
        ...rules,
        conditional_validation: {
          action: 'required',
          ...conditionalRule,
          ...updates,
        },
      },
    });
  };

  const isEnabled = Boolean(conditionalRule.enabled);
  const selectedOperator = conditionalRule.operator || 'equals';
  const selectedSourceField = availableFields.find((item) => String(item.id) === String(conditionalRule.source_field_id));
  const isComparableSource = ['number', 'date'].includes(selectedSourceField?.type || '');
  const visibleOperators = OPERATORS.filter((operator) => {
    if (['greater_than', 'less_than'].includes(operator.value)) {
      return isComparableSource;
    }

    return true;
  });
  const shouldShowValueInput = !['is_empty', 'is_not_empty'].includes(selectedOperator);
  const valueInputType = selectedSourceField?.type === 'number'
    ? 'number'
    : selectedSourceField?.type === 'date'
      ? 'date'
      : 'text';

  const updateSourceField = (sourceFieldId: string) => {
    const sourceField = availableFields.find((item) => String(item.id) === String(sourceFieldId));
    const sourceSupportsComparison = ['number', 'date'].includes(sourceField?.type || '');

    updateConditionalRule({
      source_field_id: sourceFieldId,
      operator: sourceSupportsComparison ? selectedOperator : 'equals',
      value: '',
    });
  };

  const updateOperator = (operator: string) => {
    updateConditionalRule({
      operator,
      value: ['is_empty', 'is_not_empty'].includes(operator) ? '' : conditionalRule.value || '',
    });
  };

  return (
    <div className="space-y-4 rounded-2xl border border-blue-100 bg-blue-50/40 p-4">
      <div className="flex items-center justify-between">
        <div>
          <h5 className="text-[10px] font-black uppercase tracking-widest text-blue-700">
            Conditional Validation
          </h5>
          <p className="mt-1 text-[10px] font-semibold leading-relaxed text-blue-500/80">
            Make this field required only when another field matches a condition.
          </p>
        </div>
        <input
          type="checkbox"
          checked={isEnabled}
          onChange={(event) => updateConditionalRule({ enabled: event.target.checked })}
          className="h-5 w-5 cursor-pointer rounded-lg border-slate-300 text-[#1148ad] focus:ring-[#1148ad]"
        />
      </div>

      {isEnabled && (
        <div className="space-y-3">
          <div>
            <label className="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">
              When Field
            </label>
            <select
              value={conditionalRule.source_field_id || ''}
              onChange={(event) => updateSourceField(event.target.value)}
              className="w-full rounded-xl border border-slate-100 bg-white px-4 py-3 text-xs font-black text-slate-700 shadow-inner"
            >
              <option value="">Select field...</option>
              {availableFields.map((item) => (
                <option key={item.id} value={item.id}>
                  {item.label || item.type}
                </option>
              ))}
            </select>
          </div>

          <div>
            <label className="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">
              Condition
            </label>
            <select
              value={selectedOperator}
              onChange={(event) => updateOperator(event.target.value)}
              className="w-full rounded-xl border border-slate-100 bg-white px-4 py-3 text-xs font-black text-slate-700 shadow-inner"
            >
              {visibleOperators.map((operator) => (
                <option key={operator.value} value={operator.value}>
                  {operator.label}
                </option>
              ))}
            </select>
          </div>

          {shouldShowValueInput && (
            <div>
              <label className="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">
                Value
              </label>
              <input
                type={valueInputType}
                value={conditionalRule.value || ''}
                onChange={(event) => updateConditionalRule({ value: event.target.value })}
                placeholder={valueInputType === 'number' ? 'Example: 18' : valueInputType === 'date' ? '' : 'Example: Tunisia'}
                className="w-full rounded-xl border border-slate-100 bg-white px-4 py-3 text-xs font-bold text-slate-700 shadow-inner"
              />
            </div>
          )}

          <div className="rounded-xl border border-blue-100 bg-white/70 p-3">
            <p className="text-[10px] font-bold leading-relaxed text-slate-500">
              Result: <span className="font-black text-slate-800">{field.label}</span> becomes required when this condition is true.
            </p>
          </div>
        </div>
      )}
    </div>
  );
};

export default ConditionalValidationProperties;
