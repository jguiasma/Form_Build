import type {
  PublicFormErrors,
  PublicFormField,
  PublicFormValues,
} from "../types/public-form.types";

const isEmptyValue = (value: any) => {
  return (
    value === "" ||
    value === null ||
    value === undefined ||
    (Array.isArray(value) && value.length === 0)
  );
};

const normalizeValue = (value: any) => {
  if (Array.isArray(value)) {
    return value.map((item) => String(item).toLowerCase().trim());
  }

  return String(value ?? "").toLowerCase().trim();
};

const conditionMatches = (rule: any, values: PublicFormValues) => {
  if (!rule?.enabled || !rule.source_field_id) {
    return false;
  }

  const sourceValue = values[rule.source_field_id];
  const expectedValue = rule.value;
  const operator = rule.operator || "equals";

  if (operator === "is_empty") {
    return isEmptyValue(sourceValue);
  }

  if (operator === "is_not_empty") {
    return !isEmptyValue(sourceValue);
  }

  const source = normalizeValue(sourceValue);
  const expected = normalizeValue(expectedValue);

  if (operator === "equals") {
    return Array.isArray(source) ? source.includes(String(expected)) : source === expected;
  }

  if (operator === "not_equals") {
    return Array.isArray(source) ? !source.includes(String(expected)) : source !== expected;
  }

  if (operator === "contains") {
    return Array.isArray(source)
      ? source.some((item) => item.includes(String(expected)))
      : source.includes(String(expected));
  }

  if (operator === "greater_than") {
    return Number(sourceValue) > Number(expectedValue);
  }

  if (operator === "less_than") {
    return Number(sourceValue) < Number(expectedValue);
  }

  return false;
};

const isFieldRequired = (field: PublicFormField, values: PublicFormValues) => {
  const rule = field.validation_rules?.conditional_validation;

  return field.is_required || (
    rule?.action === "required" &&
    conditionMatches(rule, values)
  );
};

export const validatePublicFormField = (
  field: PublicFormField,
  value: any,
  values: PublicFormValues = {}
) => {
  const rules = field.validation_rules || {};
  const phonePatterns: Record<string, RegExp> = {
    TN: /^(?:\+216)?[24579]\d{7}$/,
    FR: /^(?:(?:\+33|0)[1-9])(?:[\s.-]?\d{2}){4}$/,
    US: /^(?:\+1)?[\s.-]?\(?[2-9]\d{2}\)?[\s.-]?[2-9]\d{2}[\s.-]?\d{4}$/,
  };

  const validateValueFormat = (type: string, fieldValue: any) => {
    if (fieldValue === "" || fieldValue === null || fieldValue === undefined) {
      return null;
    }

    const stringValue = String(fieldValue);

    if (type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(stringValue)) {
      return "Please enter a valid email address";
    }

    if (type === "email" && Array.isArray(rules.allowed_domains) && rules.allowed_domains.length > 0) {
      const emailDomain = stringValue.split("@").pop()?.toLowerCase();
      const allowedDomains = rules.allowed_domains.map((domain: string) => String(domain).replace(/^@/, "").toLowerCase());

      if (!emailDomain || !allowedDomains.includes(emailDomain)) {
        return `Email domain must be one of: ${allowedDomains.join(", ")}`;
      }
    }

    if (type === "phone") {
      const normalizedPhone = stringValue.replace(/[\s().-]/g, "");
      const countryPattern = rules.phone_country_format ? phonePatterns[rules.phone_country_format] : null;

      if (countryPattern && !countryPattern.test(stringValue) && !countryPattern.test(normalizedPhone)) {
        return "Please enter a valid phone number for the selected country";
      }

      if (!countryPattern && !/^\+?[\d\s().-]{7,20}$/.test(stringValue)) {
        return "Please enter a valid phone number";
      }
    }

    if (type === "number" && isNaN(Number(stringValue))) {
      return "Please enter a valid number";
    }

    if (type === "date") {
      if (!/^\d{4}-\d{2}-\d{2}$/.test(stringValue)) {
        return "Please enter a valid date";
      }

      const date = new Date(`${stringValue}T00:00:00Z`);
      const normalizedDate = date.toISOString().slice(0, 10);

      if (Number.isNaN(date.getTime()) || normalizedDate !== stringValue) {
        return "Please enter a valid date";
      }
    }

    if (type === "select" && stringValue.trim() === "") {
      return "Please select a valid option";
    }

    return null;
  };

  if (isFieldRequired(field, values)) {
    if (isEmptyValue(value)) {
      return field.custom_error_message || "This field is required";
    }
  }

  if (field.type === "file" && value) {
    const files = Array.isArray(value) ? value : [value];

    if (rules.max_size_mb) {
      const maxBytes = Number(rules.max_size_mb) * 1024 * 1024;
      if (files.some((file: File) => file.size > maxBytes)) {
        return `File size must be less than ${rules.max_size_mb}MB`;
      }
    }

    if (Array.isArray(rules.allowed_types) && !rules.allowed_types.includes("*")) {
      const allowedTypes = rules.allowed_types
        .flatMap((type: string) => String(type).split(","))
        .map((type: string) => type.trim().toLowerCase())
        .filter(Boolean);
      const hasInvalidFile = files.some((file: File) => {
        const extension = file.name.split(".").pop()?.toLowerCase();
        return !allowedTypes.some((type: string) => {
          if (type.endsWith("/*")) return file.type.startsWith(type.replace("/*", "/"));
          if (type.includes("/")) return file.type.toLowerCase() === type;
          return extension === type.replace(".", "");
        });
      });

      if (hasInvalidFile) {
        return `Allowed file types: ${allowedTypes.join(", ")}`;
      }
    }
  }

  if (value && typeof value === "string") {
    const formatError = validateValueFormat(field.type, value);

    if (formatError) {
      return formatError;
    }

    const supportsTextRules = ["text", "textarea", "phone", "password"].includes(field.type);

    if (supportsTextRules && rules.min_length) {
      if (value.length < Number(rules.min_length)) {
        return `Minimum ${rules.min_length} characters`;
      }
    }

    if (supportsTextRules && rules.max_length) {
      if (value.length > Number(rules.max_length)) {
        return `Maximum ${rules.max_length} characters`;
      }
    }

    if (supportsTextRules && rules.pattern) {
      try {
        if (!new RegExp(rules.pattern).test(value)) {
          return "Invalid format";
        }
      } catch (error) {
        console.error("Invalid regex pattern", rules.pattern);
      }
    }

    if (["text", "textarea"].includes(field.type) && Array.isArray(rules.forbidden_words) && rules.forbidden_words.length > 0) {
      const lowerValue = value.toLowerCase();
      const forbiddenWord = rules.forbidden_words.find((word: string) => lowerValue.includes(String(word).toLowerCase()));

      if (forbiddenWord) {
        return `This field cannot contain "${forbiddenWord}"`;
      }
    }
  }

  if (value !== "" && value !== null && value !== undefined) {
    if (field.type === "number") {
      const numberValue = Number(value);

      if (rules.min !== undefined && rules.min !== null && numberValue < Number(rules.min)) {
        return `Minimum value is ${rules.min}`;
      }

      if (rules.max !== undefined && rules.max !== null && numberValue > Number(rules.max)) {
        return `Maximum value is ${rules.max}`;
      }
    }

  }

  return null;
};

export const validatePublicFormStep = (
  fields: PublicFormField[],
  values: PublicFormValues
) => {
  const errors: PublicFormErrors = {};

  fields.forEach((field) => {
    if (["button", "submit", "divider"].includes(field.type)) {
      return;
    }

    const value = values[field.id!] ?? "";
    const error = validatePublicFormField(field, value, values);

    if (error) {
      errors[field.id!] = error;
    }
  });

  return {
    errors,
    isValid: Object.keys(errors).length === 0,
  };
};
