<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

/**
 * Transforms the data submitted with a POST request from its PHP representation
 * (parsedBody) to its representation in the app (formData).
 * @todo Add tests, with fuzzing.
 * @phpstan-type parsedpayload array<mixed>
 */
interface IFormTransformer
{
    /**
     * Extract the submitted value for the given field and convert it to the app
     * data format.
     *
     * It is not always possible to decide whether a value evaluating to null or
     * false was submitted or if no value was submitted because of a malformed
     * or non-valid request for instance.
     * For instance unchecked checkboxes submit the same value (actually, no
     * submitted value at all, not even null), than if the field did not exist
     * in the HTML form at all. A string left blank will evaluate to an empty
     * string and not to null.
     *
     * @param parsedpayload $parsedPayload
     * @param array<mixed> $uploadedFiles Contains UploadedFileInterface
     * objects, but the user chooses the keys and how arrays are nested.
     * @return mixed The submitted value converted to the app data format, null
     * if the user submitted a value evaluating to null, a FormIssue if the form
     * must be refused as a whole (e.g. if the field is missing), or, if the user
     * can correct the value, an object that the validator refuses (e.g.
     * InvalidDateTime). Nothing that a user submits can cause an exception.
     */
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): mixed;
}
