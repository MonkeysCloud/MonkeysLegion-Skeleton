<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks;

use MonkeysLegion\Validation\Validator;
use stdClass;
use Tests\Performance\Benchmarks\Fixtures\FiveFieldDto;
use Tests\Performance\Benchmarks\Fixtures\TenFieldDto;
use Tests\Performance\Benchmarks\Fixtures\TwentyFieldDto;

/**
 * Benchmark DTO validation performance.
 */
final class ValidationBench
{
    private Validator $validator;
    private FiveFieldDto $dto5;
    private TenFieldDto $dto10;
    private TwentyFieldDto $dto20;
    private stdClass $emptyDto;

    public function __construct()
    {
        $this->validator = new Validator();

        $this->dto5 = new FiveFieldDto();
        $this->dto10 = new TenFieldDto();
        $this->dto20 = new TwentyFieldDto();
        $this->emptyDto = new stdClass();
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchValidate5Fields(): void
    {
        $this->validator->validate($this->dto5);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchValidate10Fields(): void
    {
        $this->validator->validate($this->dto10);
    }

    /**
     * @Revs(50)
     * @Iterations(5)
     * @Warmup(1)
     */
    public function benchValidate20Fields(): void
    {
        $this->validator->validate($this->dto20);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchValidateEmpty(): void
    {
        $this->validator->validate($this->emptyDto);
    }
}
